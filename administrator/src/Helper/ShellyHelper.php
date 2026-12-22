<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Administrator\Helper;

\defined('_JEXEC') or die;

use Joomla\CMS\Http\HttpFactory;
use Joomla\CMS\Log\Log;

/**
 * Ovládání relé Shelly – každá zkušebna má vlastní zařízení.
 */
abstract class ShellyHelper
{
    /**
     * Ukončení rezervace: vypne relé a znovu ho zapne s časovačem na balicí čas
     * (packup_minutes), po kterém se relé samo vypne.
     *
     * @param   object|null  $room  zkušebna (RoomHelper::get)
     *
     * @return bool  true, pokud zařízení oba příkazy přijalo (nebo zkušebna relé nemá)
     */
    public static function endSession(?object $room): bool
    {
        if (!$room) {
            return false;
        }

        $ip     = trim((string) $room->shelly_ip);
        $packup = RoomHelper::packupMinutes($room);

        // Zkušebna bez relé – není co přepínat.
        if ($ip === '') {
            return true;
        }

        if (!self::call($ip, 'turn=off')) {
            return false;
        }

        if ($packup === 0) {
            return true;
        }

        usleep(500000);

        return self::call($ip, 'turn=on&timer=' . ($packup * 60));
    }

    private static function call(string $ip, string $query): bool
    {
        $url = 'http://' . $ip . '/relay/0?' . $query;

        try {
            $response = HttpFactory::getHttp()->get($url, [], 5);

            if ($response->getStatusCode() === 200) {
                return true;
            }

            Log::add('com_zkusebny Shelly ' . $url . ' vrátilo HTTP ' . $response->getStatusCode(), Log::ERROR, 'com_zkusebny');
        } catch (\Throwable $e) {
            Log::add('com_zkusebny Shelly ' . $url . ': ' . $e->getMessage(), Log::ERROR, 'com_zkusebny');
        }

        return false;
    }
}
