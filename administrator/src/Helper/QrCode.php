<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Administrator\Helper;

\defined('_JEXEC') or die;

/**
 * Minimální generátor QR kódů (bajtový režim, korekce chyb M) s výstupem do PNG
 * bez závislostí (stačí zlib). Algoritmus podle specifikace ISO/IEC 18004,
 * struktura vychází z referenční implementace Project Nayuki (MIT).
 *
 * Kód se generuje lokálně – přístupový token se nikam neposílá.
 */
final class QrCode
{
    private const ECC_PER_BLOCK = [-1, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26, 30, 22, 22, 24, 24, 28, 28, 26, 26, 26, 26, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28];
    private const NUM_BLOCKS    = [-1, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5, 5, 8, 9, 9, 10, 10, 11, 13, 14, 16, 17, 17, 18, 20, 21, 23, 25, 26, 28, 29, 31, 33, 35, 37, 38, 40, 43, 45, 47, 49];

    /** Formátové bity úrovně M. */
    private const ECL_FORMAT_BITS = 0;

    private int $version;
    private int $size;
    /** @var bool[][] */
    private array $modules = [];
    /** @var bool[][] */
    private array $isFunction = [];

    private function __construct(string $data)
    {
        $len = \strlen($data);

        for ($ver = 1; $ver <= 40; $ver++) {
            $bits = 4 + ($ver <= 9 ? 8 : 16) + $len * 8;

            if ($bits <= self::numDataCodewords($ver) * 8) {
                break;
            }
        }

        if ($ver > 40) {
            throw new \InvalidArgumentException('Data jsou na QR kód příliš dlouhá.');
        }

        $this->version = $ver;
        $this->size    = $ver * 4 + 17;
        $row           = array_fill(0, $this->size, false);
        $this->modules    = array_fill(0, $this->size, $row);
        $this->isFunction = array_fill(0, $this->size, $row);

        $this->drawFunctionPatterns();
        $this->drawCodewords($this->addEccAndInterleave($this->encodeData($data)));

        $best = 0;
        $min  = PHP_INT_MAX;

        for ($mask = 0; $mask < 8; $mask++) {
            $this->applyMask($mask);
            $this->drawFormatBits($mask);
            $penalty = $this->penalty();

            if ($penalty < $min) {
                $min  = $penalty;
                $best = $mask;
            }

            $this->applyMask($mask);
        }

        $this->applyMask($best);
        $this->drawFormatBits($best);
    }

    /** Matice modulů (true = tmavý). */
    public static function matrix(string $data): array
    {
        return (new self($data))->modules;
    }

    /** PNG obrázek: $scale pixelů na modul, okraj $border modulů. */
    public static function png(string $data, int $scale = 8, int $border = 4): string
    {
        $modules = self::matrix($data);
        $n       = \count($modules);
        $px      = ($n + 2 * $border) * $scale;
        $raw     = '';

        for ($y = 0; $y < $px; $y++) {
            $my   = intdiv($y, $scale) - $border;
            $line = "\0";

            for ($x = 0; $x < $px; $x++) {
                $mx    = intdiv($x, $scale) - $border;
                $dark  = $my >= 0 && $my < $n && $mx >= 0 && $mx < $n && $modules[$my][$mx];
                $line .= $dark ? "\x00" : "\xFF";
            }

            $raw .= $line;
        }

        $chunk = static fn (string $type, string $body): string
            => pack('N', \strlen($body)) . $type . $body . pack('N', crc32($type . $body));

        return "\x89PNG\r\n\x1a\n"
            . $chunk('IHDR', pack('NNCCCCC', $px, $px, 8, 0, 0, 0, 0))
            . $chunk('IDAT', gzcompress($raw, 9))
            . $chunk('IEND', '');
    }

    private static function numRawDataModules(int $ver): int
    {
        $result = (16 * $ver + 128) * $ver + 64;

        if ($ver >= 2) {
            $numAlign = intdiv($ver, 7) + 2;
            $result  -= (25 * $numAlign - 10) * $numAlign - 55;

            if ($ver >= 7) {
                $result -= 36;
            }
        }

        return $result;
    }

    private static function numDataCodewords(int $ver): int
    {
        return intdiv(self::numRawDataModules($ver), 8) - self::ECC_PER_BLOCK[$ver] * self::NUM_BLOCKS[$ver];
    }

    /** @return int[] datová slova */
    private function encodeData(string $data): array
    {
        $bits = [];
        $put  = static function (int $value, int $count) use (&$bits): void {
            for ($i = $count - 1; $i >= 0; $i--) {
                $bits[] = ($value >> $i) & 1;
            }
        };

        $put(0x4, 4);
        $put(\strlen($data), $this->version <= 9 ? 8 : 16);

        foreach (str_split($data) as $ch) {
            $put(\ord($ch), 8);
        }

        $capacity = self::numDataCodewords($this->version) * 8;
        $put(0, min(4, $capacity - \count($bits)));
        $put(0, (8 - \count($bits) % 8) % 8);

        for ($pad = 0xEC; \count($bits) < $capacity; $pad ^= 0xEC ^ 0x11) {
            $put($pad, 8);
        }

        $bytes = [];

        foreach (array_chunk($bits, 8) as $byte) {
            $bytes[] = bindec(implode('', $byte));
        }

        return $bytes;
    }

    private function addEccAndInterleave(array $data): array
    {
        $numBlocks      = self::NUM_BLOCKS[$this->version];
        $blockEccLen    = self::ECC_PER_BLOCK[$this->version];
        $rawCodewords   = intdiv(self::numRawDataModules($this->version), 8);
        $numShortBlocks = $numBlocks - $rawCodewords % $numBlocks;
        $shortBlockLen  = intdiv($rawCodewords, $numBlocks);
        $divisor        = self::rsDivisor($blockEccLen);
        $blocks         = [];

        for ($i = 0, $k = 0; $i < $numBlocks; $i++) {
            $len = $shortBlockLen - $blockEccLen + ($i < $numShortBlocks ? 0 : 1);
            $dat = \array_slice($data, $k, $len);
            $k  += $len;
            $ecc = self::rsRemainder($dat, $divisor);

            if ($i < $numShortBlocks) {
                $dat[] = 0;
            }

            $blocks[] = array_merge($dat, $ecc);
        }

        $result = [];

        for ($i = 0, $n = \count($blocks[0]); $i < $n; $i++) {
            foreach ($blocks as $j => $block) {
                if ($i !== $shortBlockLen - $blockEccLen || $j >= $numShortBlocks) {
                    $result[] = $block[$i];
                }
            }
        }

        return $result;
    }

    private static function rsMultiply(int $x, int $y): int
    {
        $z = 0;

        for ($i = 7; $i >= 0; $i--) {
            $z = (($z << 1) ^ (($z >> 7) * 0x11D)) & 0xFF;
            $z ^= (($y >> $i) & 1) * $x;
        }

        return $z;
    }

    private static function rsDivisor(int $degree): array
    {
        $result              = array_fill(0, $degree, 0);
        $result[$degree - 1] = 1;
        $root                = 1;

        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < $degree; $j++) {
                $result[$j] = self::rsMultiply($result[$j], $root);

                if ($j + 1 < $degree) {
                    $result[$j] ^= $result[$j + 1];
                }
            }

            $root = self::rsMultiply($root, 0x02);
        }

        return $result;
    }

    private static function rsRemainder(array $data, array $divisor): array
    {
        $result = array_fill(0, \count($divisor), 0);

        foreach ($data as $b) {
            $factor   = $b ^ array_shift($result);
            $result[] = 0;

            foreach ($divisor as $i => $coef) {
                $result[$i] ^= self::rsMultiply($coef, $factor);
            }
        }

        return $result;
    }

    private function setFunction(int $x, int $y, bool $dark): void
    {
        $this->modules[$y][$x]    = $dark;
        $this->isFunction[$y][$x] = true;
    }

    private function drawFunctionPatterns(): void
    {
        for ($i = 0; $i < $this->size; $i++) {
            $this->setFunction(6, $i, $i % 2 === 0);
            $this->setFunction($i, 6, $i % 2 === 0);
        }

        foreach ([[3, 3], [$this->size - 4, 3], [3, $this->size - 4]] as [$x, $y]) {
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    $dist = max(abs($dx), abs($dy));
                    $xx   = $x + $dx;
                    $yy   = $y + $dy;

                    if ($xx >= 0 && $xx < $this->size && $yy >= 0 && $yy < $this->size) {
                        $this->setFunction($xx, $yy, $dist !== 2 && $dist !== 4);
                    }
                }
            }
        }

        $pos      = $this->alignmentPositions();
        $numAlign = \count($pos);

        for ($i = 0; $i < $numAlign; $i++) {
            for ($j = 0; $j < $numAlign; $j++) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $numAlign - 1) || ($i === $numAlign - 1 && $j === 0)) {
                    continue;
                }

                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $this->setFunction($pos[$i] + $dx, $pos[$j] + $dy, max(abs($dx), abs($dy)) !== 1);
                    }
                }
            }
        }

        $this->drawFormatBits(0);
        $this->drawVersion();
    }

    private function alignmentPositions(): array
    {
        if ($this->version === 1) {
            return [];
        }

        $numAlign = intdiv($this->version, 7) + 2;
        $step     = $this->version === 32 ? 26 : (int) ceil(($this->version * 4 + 4) / ($numAlign * 2 - 2)) * 2;
        $result   = [6];

        for ($pos = $this->size - 7; \count($result) < $numAlign; $pos -= $step) {
            array_splice($result, 1, 0, [$pos]);
        }

        return $result;
    }

    private function drawFormatBits(int $mask): void
    {
        $data = self::ECL_FORMAT_BITS << 3 | $mask;
        $rem  = $data;

        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        }

        $bits = ($data << 10 | $rem) ^ 0x5412;
        $bit  = static fn (int $i): bool => (($bits >> $i) & 1) !== 0;

        for ($i = 0; $i <= 5; $i++) {
            $this->setFunction(8, $i, $bit($i));
        }

        $this->setFunction(8, 7, $bit(6));
        $this->setFunction(8, 8, $bit(7));
        $this->setFunction(7, 8, $bit(8));

        for ($i = 9; $i < 15; $i++) {
            $this->setFunction(14 - $i, 8, $bit($i));
        }

        for ($i = 0; $i < 8; $i++) {
            $this->setFunction($this->size - 1 - $i, 8, $bit($i));
        }

        for ($i = 8; $i < 15; $i++) {
            $this->setFunction(8, $this->size - 15 + $i, $bit($i));
        }

        $this->setFunction(8, $this->size - 8, true);
    }

    private function drawVersion(): void
    {
        if ($this->version < 7) {
            return;
        }

        $rem = $this->version;

        for ($i = 0; $i < 12; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 11) * 0x1F25);
        }

        $bits = $this->version << 12 | $rem;

        for ($i = 0; $i < 18; $i++) {
            $dark = (($bits >> $i) & 1) !== 0;
            $a    = $this->size - 11 + $i % 3;
            $b    = intdiv($i, 3);
            $this->setFunction($a, $b, $dark);
            $this->setFunction($b, $a, $dark);
        }
    }

    private function drawCodewords(array $data): void
    {
        $i     = 0;
        $total = \count($data) * 8;

        for ($right = $this->size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }

            for ($vert = 0; $vert < $this->size; $vert++) {
                for ($j = 0; $j < 2; $j++) {
                    $x      = $right - $j;
                    $upward = (($right + 1) & 2) === 0;
                    $y      = $upward ? $this->size - 1 - $vert : $vert;

                    if (!$this->isFunction[$y][$x] && $i < $total) {
                        $this->modules[$y][$x] = (($data[$i >> 3] >> (7 - ($i & 7))) & 1) !== 0;
                        $i++;
                    }
                }
            }
        }
    }

    private function applyMask(int $mask): void
    {
        for ($y = 0; $y < $this->size; $y++) {
            for ($x = 0; $x < $this->size; $x++) {
                $invert = match ($mask) {
                    0 => ($x + $y) % 2 === 0,
                    1 => $y % 2 === 0,
                    2 => $x % 3 === 0,
                    3 => ($x + $y) % 3 === 0,
                    4 => (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0,
                    5 => $x * $y % 2 + $x * $y % 3 === 0,
                    6 => ($x * $y % 2 + $x * $y % 3) % 2 === 0,
                    7 => (($x + $y) % 2 + $x * $y % 3) % 2 === 0,
                };

                if ($invert && !$this->isFunction[$y][$x]) {
                    $this->modules[$y][$x] = !$this->modules[$y][$x];
                }
            }
        }
    }

    /** Zjednodušené hodnocení masky (pravidla 1, 2 a 4 normy). */
    private function penalty(): int
    {
        $n      = $this->size;
        $result = 0;
        $dark   = 0;

        for ($a = 0; $a < $n; $a++) {
            foreach ([true, false] as $rows) {
                $run  = 0;
                $prev = null;

                for ($b = 0; $b < $n; $b++) {
                    $color = $rows ? $this->modules[$a][$b] : $this->modules[$b][$a];

                    if ($color === $prev) {
                        $run++;

                        if ($run === 5) {
                            $result += 3;
                        } elseif ($run > 5) {
                            $result++;
                        }
                    } else {
                        $run  = 1;
                        $prev = $color;
                    }
                }
            }
        }

        for ($y = 0; $y < $n; $y++) {
            for ($x = 0; $x < $n; $x++) {
                $c = $this->modules[$y][$x];
                $dark += $c ? 1 : 0;

                if ($x < $n - 1 && $y < $n - 1 && $c === $this->modules[$y][$x + 1] && $c === $this->modules[$y + 1][$x] && $c === $this->modules[$y + 1][$x + 1]) {
                    $result += 3;
                }
            }
        }

        $total = $n * $n;
        $k     = (int) ceil(abs($dark * 20 - $total * 10) / $total) - 1;

        return $result + max(0, $k) * 10;
    }
}
