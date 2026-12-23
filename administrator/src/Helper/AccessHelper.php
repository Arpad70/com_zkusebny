<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Administrator\Helper;

\defined('_JEXEC') or die;

use Joomla\CMS\Date\Date;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\Database\ParameterType;

/**
 * Zaplacení rezervace a přístupový QR kód.
 *
 * QR kód obsahuje text "ZK1:" + náhodný 256bitový token (64 hex znaků).
 * Čtečka ho pošle na API (v1/zkusebny/access/verify) a dveře odemkne jen při
 * odpovědi "allow": true. Kód platí jen pro zkušebnu, pro kterou byl vydán.
 */
abstract class AccessHelper
{
    public const QR_PREFIX = 'ZK1:';

    public static function load(int $id): ?object
    {
        $db    = ZkusebnyHelper::db();
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__zkusebny_reservations'))
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);

        return $db->setQuery($query)->loadObject() ?: null;
    }

    /**
     * Označí rezervaci jako zaplacenou a pošle zákazníkovi QR kód.
     * Bezpečné opakovat (push i návrat zákazníka mohou přijít oba).
     */
    public static function markPaid(int $id, string $transId = ''): bool
    {
        $reservation = self::load($id);

        if (!$reservation) {
            return false;
        }

        if ($transId !== '' && $reservation->payment_trans_id !== null && $reservation->payment_trans_id !== $transId) {
            Log::add('com_zkusebny: platba ' . $transId . ' nepatří k rezervaci #' . $id, Log::WARNING, 'com_zkusebny');

            return false;
        }

        $db   = ZkusebnyHelper::db();
        $now  = ZkusebnyHelper::nowSql();
        $paid = 1;

        $query = $db->getQuery(true)
            ->update($db->quoteName('#__zkusebny_reservations'))
            ->set($db->quoteName('updated_at') . ' = UTC_TIMESTAMP()')
            ->set($db->quoteName('payment_status') . ' = :paid')
            ->set($db->quoteName('paid_at') . ' = :now')
            ->where($db->quoteName('id') . ' = :id')
            ->where($db->quoteName('payment_status') . ' = 0')
            ->bind(':paid', $paid, ParameterType::INTEGER)
            ->bind(':now', $now)
            ->bind(':id', $id, ParameterType::INTEGER);
        $db->setQuery($query)->execute();

        $firstTime = $db->getAffectedRows() === 1;

        if ($firstTime && (int) $reservation->state !== ZkusebnyHelper::STATE_ACTIVE) {
            // Platba dorazila až po zrušení (např. vypršel čas na zaplacení).
            ZkusebnyHelper::sendMail(
                ZkusebnyHelper::adminEmail(),
                Text::_('COM_ZKUSEBNY_EMAIL_PAID_CANCELLED_SUBJECT'),
                Text::sprintf('COM_ZKUSEBNY_EMAIL_PAID_CANCELLED_BODY', $id, $transId)
            );

            return true;
        }

        self::sendAccess($id);

        return true;
    }

    /**
     * Vygeneruje přístupový kód (pokud chybí) a jednou pošle e-mail s QR kódem.
     * Jen pro aktivní zaplacené rezervace.
     */
    public static function sendAccess(int $id, bool $resend = false): bool
    {
        $reservation = self::load($id);

        if (!$reservation || (int) $reservation->state !== ZkusebnyHelper::STATE_ACTIVE || (int) $reservation->payment_status !== 1) {
            return false;
        }

        $db = ZkusebnyHelper::db();

        if (empty($reservation->access_code)) {
            $code  = bin2hex(random_bytes(32));
            $query = $db->getQuery(true)
                ->update($db->quoteName('#__zkusebny_reservations'))
                ->set($db->quoteName('updated_at') . ' = UTC_TIMESTAMP()')
                ->set($db->quoteName('access_code') . ' = :code')
                ->where($db->quoteName('id') . ' = :id')
                ->where($db->quoteName('access_code') . ' IS NULL')
                ->bind(':code', $code)
                ->bind(':id', $id, ParameterType::INTEGER);
            $db->setQuery($query)->execute();

            $reservation = self::load($id);
        }

        if (!$resend) {
            $query = $db->getQuery(true)
                ->update($db->quoteName('#__zkusebny_reservations'))
                ->set($db->quoteName('updated_at') . ' = UTC_TIMESTAMP()')
                ->set($db->quoteName('access_sent') . ' = 1')
                ->where($db->quoteName('id') . ' = :id')
                ->where($db->quoteName('access_sent') . ' = 0')
                ->bind(':id', $id, ParameterType::INTEGER);
            $db->setQuery($query)->execute();

            if ($db->getAffectedRows() !== 1) {
                return false;
            }
        }

        return self::sendAccessEmail($reservation);
    }

    public static function qrPayload(string $accessCode): string
    {
        return self::QR_PREFIX . $accessCode;
    }

    /** Časové okno, kdy QR kód otevře dveře (UTC). */
    public static function validWindow(object $reservation): array
    {
        $before = max(0, (int) ZkusebnyHelper::config('access_before_minutes', '10')) * 60;
        $from   = (new Date('@' . ((new Date($reservation->slot_start, 'UTC'))->toUnix() - $before)))->toSql();

        return [$from, (string) $reservation->real_end];
    }

    private static function sendAccessEmail(object $reservation): bool
    {
        $user = ZkusebnyHelper::user((int) $reservation->user_id);

        if (empty($user->email)) {
            return false;
        }

        [$from, $until] = self::validWindow($reservation);

        $start = ZkusebnyHelper::formatDate($reservation->slot_start, $user);
        $valid = ZkusebnyHelper::formatDate($from, $user) . ' – ' . ZkusebnyHelper::formatDate($until, $user, 'H:i');
        $png   = QrCode::png(self::qrPayload($reservation->access_code), 8);
        $esc   = static fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

        $html = '<p>' . $esc(Text::sprintf('COM_ZKUSEBNY_EMAIL_ACCESS_GREETING', $user->name)) . '</p>'
            . '<p>' . $esc(Text::sprintf('COM_ZKUSEBNY_EMAIL_ACCESS_INTRO', RoomHelper::label(RoomHelper::get((int) $reservation->room_id)), $start, (int) $reservation->paid_hours)) . '</p>'
            . '<p><img src="cid:zkusebny-qr" alt="QR" width="264" height="264"></p>'
            . '<p>' . $esc(Text::sprintf('COM_ZKUSEBNY_EMAIL_ACCESS_VALID', $valid)) . '</p>'
            . '<p>' . $esc(Text::_('COM_ZKUSEBNY_EMAIL_ACCESS_KEEP')) . '</p>';

        try {
            $mailer = Factory::getMailer();
            $mailer->setSubject(Text::_('COM_ZKUSEBNY_EMAIL_ACCESS_SUBJECT'));
            $mailer->isHtml(true);
            $mailer->setBody($html);
            $mailer->AltBody = strip_tags(str_replace('</p>', "\n\n", $html));
            $mailer->addStringEmbeddedImage($png, 'zkusebny-qr', 'vstup-qr.png', 'base64', 'image/png');
            $mailer->addRecipient($user->email);

            return (bool) $mailer->Send();
        } catch (\Throwable $e) {
            Log::add('com_zkusebny QR e-mail: ' . $e->getMessage(), Log::WARNING, 'com_zkusebny');

            return false;
        }
    }

    /**
     * Ověření kódu ze čtečky.
     *
     * @return array{allow: bool, reason: string, reservation_id?: int, valid_from?: string, valid_until?: string}
     */
    public static function verify(string $scanned, int $roomId): array
    {
        $code = str_starts_with($scanned, self::QR_PREFIX) ? substr($scanned, \strlen(self::QR_PREFIX)) : $scanned;

        if (!preg_match('/^[0-9a-f]{64}$/', $code)) {
            return ['allow' => false, 'reason' => 'invalid_code'];
        }

        $db    = ZkusebnyHelper::db();
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__zkusebny_reservations'))
            ->where($db->quoteName('access_code') . ' = :code')
            ->bind(':code', $code);
        $r = $db->setQuery($query)->loadObject();

        if (!$r) {
            return ['allow' => false, 'reason' => 'unknown_code'];
        }

        if ((int) $r->room_id !== $roomId) {
            return ['allow' => false, 'reason' => 'wrong_room'];
        }

        if ((int) $r->state !== ZkusebnyHelper::STATE_ACTIVE) {
            return ['allow' => false, 'reason' => (int) $r->state === ZkusebnyHelper::STATE_CANCELLED ? 'cancelled' : 'finished', 'reservation_id' => (int) $r->id];
        }

        if ((int) $r->payment_status !== 1) {
            return ['allow' => false, 'reason' => 'unpaid', 'reservation_id' => (int) $r->id];
        }

        [$from, $until] = self::validWindow($r);
        $now            = ZkusebnyHelper::nowSql();
        $result         = ['reservation_id' => (int) $r->id, 'valid_from' => $from, 'valid_until' => $until];

        if ($now < $from) {
            return ['allow' => false, 'reason' => 'too_early'] + $result;
        }

        if ($now >= $until) {
            return ['allow' => false, 'reason' => 'expired'] + $result;
        }

        // První odemčení si zapamatujeme.
        $id     = (int) $r->id;
        $update = $db->getQuery(true)
            ->update($db->quoteName('#__zkusebny_reservations'))
            ->set($db->quoteName('updated_at') . ' = UTC_TIMESTAMP()')
            ->set($db->quoteName('unlocked_at') . ' = :now')
            ->where($db->quoteName('id') . ' = :id')
            ->where($db->quoteName('unlocked_at') . ' IS NULL')
            ->bind(':now', $now)
            ->bind(':id', $id, ParameterType::INTEGER);
        $db->setQuery($update)->execute();

        return ['allow' => true, 'reason' => 'ok'] + $result;
    }
}
