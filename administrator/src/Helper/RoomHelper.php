<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Administrator\Helper;

\defined('_JEXEC') or die;

use Joomla\Database\ParameterType;

/**
 * Zkušebny a pobočky: načtení, výchozí hodnoty a popisky.
 */
abstract class RoomHelper
{
    private static array $cache = [];

    /** Zkušebna včetně údajů pobočky (location_title, street, city, zip, location_published). */
    public static function get(int $roomId): ?object
    {
        if (!\array_key_exists($roomId, self::$cache)) {
            $db    = ZkusebnyHelper::db();
            $query = self::baseQuery()
                ->where($db->quoteName('r.id') . ' = :id')
                ->bind(':id', $roomId, ParameterType::INTEGER);

            self::$cache[$roomId] = $db->setQuery($query)->loadObject() ?: null;
        }

        return self::$cache[$roomId];
    }

    /** Zkušebna podle klíče čtečky (pro ověření QR kódu). */
    public static function getByReaderKey(string $key): ?object
    {
        if ($key === '') {
            return null;
        }

        $db    = ZkusebnyHelper::db();
        $query = self::baseQuery()
            ->where($db->quoteName('r.reader_key') . ' = :key')
            ->bind(':key', $key);

        foreach ($db->setQuery($query)->loadObjectList() as $room) {
            if (hash_equals((string) $room->reader_key, $key)) {
                return $room;
            }
        }

        return null;
    }

    /** Zkušebny, které lze rezervovat (zveřejněná zkušebna i pobočka), seřazené podle poboček. */
    public static function bookable(): array
    {
        $db    = ZkusebnyHelper::db();
        $query = self::baseQuery()
            ->where($db->quoteName('r.published') . ' = 1')
            ->where($db->quoteName('l.published') . ' = 1')
            ->order([$db->quoteName('l.ordering'), $db->quoteName('l.title'), $db->quoteName('r.ordering'), $db->quoteName('r.title')]);

        return $db->setQuery($query)->loadObjectList() ?: [];
    }

    public static function isBookable(?object $room): bool
    {
        return $room && (int) $room->published === 1 && (int) $room->location_published === 1;
    }

    public static function packupMinutes(?object $room): int
    {
        $value = $room && $room->packup_minutes !== null ? (int) $room->packup_minutes : (int) ZkusebnyHelper::config('packup_minutes', '15');

        return max(0, $value);
    }

    public static function pricePerHour(?object $room): float
    {
        if ($room && $room->price_per_hour !== null) {
            return (float) $room->price_per_hour;
        }

        return (float) str_replace(',', '.', ZkusebnyHelper::config('price_per_hour', '0'));
    }

    public static function address(?object $room): string
    {
        if (!$room) {
            return '';
        }

        return implode(', ', array_filter([trim((string) $room->street), trim(trim((string) $room->zip) . ' ' . trim((string) $room->city))]));
    }

    /** Např. "Zkušebna A (Pobočka Karlín, Thámova 5, 186 00 Praha)". */
    public static function label(?object $room): string
    {
        if (!$room) {
            return '?';
        }

        $where = implode(', ', array_filter([(string) $room->location_title, self::address($room)]));

        return $room->title . ($where !== '' ? ' (' . $where . ')' : '');
    }

    public static function clearCache(): void
    {
        self::$cache = [];
    }

    private static function baseQuery(): \Joomla\Database\QueryInterface
    {
        $db = ZkusebnyHelper::db();

        return $db->getQuery(true)
            ->select([
                'r.*',
                $db->quoteName('l.title', 'location_title'),
                $db->quoteName('l.street'),
                $db->quoteName('l.city'),
                $db->quoteName('l.zip'),
                $db->quoteName('l.published', 'location_published'),
            ])
            ->from($db->quoteName('#__zkusebny_rooms', 'r'))
            ->join('INNER', $db->quoteName('#__zkusebny_locations', 'l'), $db->quoteName('l.id') . ' = ' . $db->quoteName('r.location_id'));
    }
}
