<?php

/**
 * @package     com_zkusebny
 * @license     GPL-2.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Administrator\Helper;

\defined('_JEXEC') or die;

use Joomla\CMS\Http\HttpFactory;
use Joomla\CMS\Log\Log;

/**
 * Ovládání relé Shelly.
 */
abstract class ShellyHelper
{
    /**
     * Ukončení rezervace: vypne relé a znovu ho zapne s časovačem na balicí čas
     * (packup_minutes), po kterém se relé samo vypne.
     *
     * @return bool  true, pokud zařízení oba příkazy přijalo
     */
    public static function endSession(): bool
    {
        $ip     = ZkusebnyHelper::config('shelly_ip');
        $packup = max(0, (int) ZkusebnyHelper::config('packup_minutes', '15'));

        if ($ip === '') {
            Log::add('com_zkusebny: shelly_ip není nastavena', Log::ERROR, 'com_zkusebny');

            return false;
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
