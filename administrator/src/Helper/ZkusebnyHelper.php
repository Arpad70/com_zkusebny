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
use Joomla\CMS\Http\HttpFactory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\User\User;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseInterface;

/**
 * Sdílené funkce komponenty: konfigurace, časová pásma a notifikace.
 *
 * Funguje na webu, v administraci, v API i v cron skriptech (bez aplikace),
 * proto nepoužívá Factory::getUser() ani Factory::getApplication().
 *
 * Všechny časy v databázi jsou v UTC.
 */
abstract class ZkusebnyHelper
{
    public const STATE_CANCELLED = -1;
    public const STATE_FINISHED  = 0;
    public const STATE_ACTIVE    = 1;

    private static ?array $config = null;

    public static function db(): DatabaseInterface
    {
        return Factory::getContainer()->get(DatabaseInterface::class);
    }

    public static function config(string $key, string $default = ''): string
    {
        if (self::$config === null) {
            $db    = self::db();
            $query = $db->getQuery(true)
                ->select([$db->quoteName('key'), $db->quoteName('value')])
                ->from($db->quoteName('#__zkusebny_config'));

            self::$config = $db->setQuery($query)->loadAssocList('key', 'value') ?: [];
        }

        return (string) (self::$config[$key] ?? $default);
    }

    /** Vynutí nové načtení konfigurace (po uložení nastavení). */
    public static function resetConfig(): void
    {
        self::$config = null;
    }

    public static function user(int $userId): User
    {
        return Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($userId);
    }

    /** Aktuální čas v UTC ve formátu pro SQL. */
    public static function nowSql(string $modify = ''): string
    {
        $date = new Date('now', 'UTC');

        if ($modify !== '') {
            $date->modify($modify);
        }

        return $date->toSql();
    }

    public static function siteTimezone(): string
    {
        return class_exists('JConfig') ? ((new \JConfig())->offset ?: 'UTC') : 'UTC';
    }

    /** Převede čas z DB (UTC) do časového pásma uživatele (nebo webu) pro zobrazení. */
    public static function formatDate(?string $utc, ?User $user = null, string $format = 'd.m.Y H:i'): string
    {
        if (empty($utc)) {
            return '';
        }

        $tz = $user ? $user->getParam('timezone', self::siteTimezone()) : self::siteTimezone();

        $date = new Date($utc, 'UTC');
        $date->setTimezone(new \DateTimeZone($tz ?: 'UTC'));

        return $date->format($format, true);
    }

    public static function adminEmail(): string
    {
        return class_exists('JConfig') ? (string) (new \JConfig())->mailfrom : '';
    }

    public static function sendMail(string $to, string $subject, string $body): bool
    {
        if ($to === '') {
            return false;
        }

        try {
            $mailer = Factory::getMailer();
            $mailer->setSubject($subject);
            $mailer->setBody($body);
            $mailer->addRecipient($to);

            return (bool) $mailer->Send();
        } catch (\Throwable $e) {
            Log::add('com_zkusebny mail: ' . $e->getMessage(), Log::WARNING, 'com_zkusebny');

            return false;
        }
    }

    public static function sendUserMail(User $user, string $subject, string $message): bool
    {
        return self::sendMail((string) $user->email, $subject, $message);
    }

    /**
     * @param  string  $idempotencyKey  volitelný klíč proti dvojímu odeslání při opakování (TopSMS Idempotency-Key)
     * @param  int     $reservationId   rezervace, ke které SMS patří (historie a doručenky)
     */
    public static function sendUserSms(User $user, string $message, string $idempotencyKey = '', int $reservationId = 0): bool
    {
        if (!$user->id || self::config('sms_enabled') !== '1') {
            return false;
        }

        $phone = self::userPhone($user);

        return $phone !== '' && self::sendSms($phone, $message, $idempotencyKey, $reservationId, (int) $user->id);
    }

    public static function sendAdminSms(string $message, int $reservationId = 0): bool
    {
        $phone = self::config('admin_phone');

        return $phone !== '' && self::config('sms_enabled') === '1' && self::sendSms($phone, $message, '', $reservationId);
    }

    /**
     * Telefon uživatele: parametr "phone" v nastavení uživatele, jinak pole Telefon
     * z pluginu Uživatel – Profil (#__user_profiles, profile.phone).
     */
    public static function userPhone(User $user): string
    {
        $phone = (string) $user->getParam('phone', '');

        if ($phone === '' && $user->id) {
            $db     = self::db();
            $userId = (int) $user->id;
            $query  = $db->getQuery(true)
                ->select($db->quoteName('profile_value'))
                ->from($db->quoteName('#__user_profiles'))
                ->where($db->quoteName('user_id') . ' = :uid')
                ->where($db->quoteName('profile_key') . ' = ' . $db->quote('profile.phone'))
                ->bind(':uid', $userId, \Joomla\Database\ParameterType::INTEGER);

            try {
                $value = (string) $db->setQuery($query)->loadResult();
                $phone = (string) (json_decode($value) ?? $value);
            } catch (\Throwable $e) {
                // Tabulka profilů nemusí existovat.
            }
        }

        return self::normalizePhone($phone);
    }

    /** Převede číslo do mezinárodního formátu (+420…); 9místné číslo bere jako české. */
    public static function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/[^0-9+]/', '', $phone);

        if (str_starts_with($phone, '00')) {
            $phone = '+' . substr($phone, 2);
        } elseif (preg_match('/^[0-9]{9}$/', $phone)) {
            $phone = '+420' . $phone;
        }

        return preg_match('/^\+[0-9]{8,15}$/', $phone) ? $phone : '';
    }

    /**
     * Odeslání SMS přes TopSMS REST API (https://www.topsms.cz/api-integrace/rest-api).
     * Přístupové údaje (Client ID, Secret, odesílatel) se nastavují v administraci.
     * Každý pokus se zapíše do historie SMS (SmsHelper), doručenku pak pošle TopSMS na webhook.
     */
    public static function sendSms(string $phone, string $message, string $idempotencyKey = '', int $reservationId = 0, int $userId = 0): bool
    {
        $phone    = self::normalizePhone($phone);
        $clientId = self::config('topsms_client_id');
        $secret   = self::config('topsms_secret');

        if ($phone === '' || $clientId === '' || $secret === '') {
            Log::add('com_zkusebny SMS: chybí číslo nebo přístupové údaje TopSMS', Log::WARNING, 'com_zkusebny');

            if ($phone !== '') {
                SmsHelper::record($phone, $message, SmsHelper::STATUS_ERROR, ['code' => 'not_configured', 'error' => 'TopSMS není nastavené'], $reservationId, $userId);
            }

            return false;
        }

        $payload = ['to' => $phone, 'text' => $message];
        $sender  = self::config('topsms_sender');

        if ($sender !== '') {
            $payload['from'] = mb_substr($sender, 0, 11);
        }

        $headers = [
            'Authorization' => 'Bearer ' . $clientId . ':' . $secret,
            'Content-Type'  => 'application/json; charset=utf-8',
            'Accept'        => 'application/json',
        ];

        if ($idempotencyKey !== '') {
            $headers['Idempotency-Key'] = substr(preg_replace('/[^\x21-\x7E]/', '', $idempotencyKey), 0, 255);
        }

        try {
            $response = HttpFactory::getHttp()->post(
                'https://www.topsms.cz/api/sms/send',
                json_encode($payload, JSON_UNESCAPED_UNICODE),
                $headers,
                15
            );

            $code = $response->getStatusCode();
            $body = json_decode((string) $response->getBody(), true) ?: [];

            if ($code === 200 && !empty($body['ok'])) {
                SmsHelper::record($phone, $message, SmsHelper::STATUS_SENT, $body, $reservationId, $userId);

                return true;
            }

            Log::add(
                'com_zkusebny TopSMS HTTP ' . $code . ': ' . ($body['code'] ?? '') . ' ' . ($body['error'] ?? ''),
                Log::WARNING,
                'com_zkusebny'
            );

            SmsHelper::record($phone, $message, SmsHelper::STATUS_ERROR, [
                'code'  => (string) ($body['code'] ?? 'http_' . $code),
                'error' => (string) ($body['error'] ?? ''),
            ], $reservationId, $userId);
        } catch (\Throwable $e) {
            Log::add('com_zkusebny TopSMS: ' . $e->getMessage(), Log::WARNING, 'com_zkusebny');
            SmsHelper::record($phone, $message, SmsHelper::STATUS_ERROR, ['code' => 'connection', 'error' => $e->getMessage()], $reservationId, $userId);
        }

        return false;
    }

    public static function sendPush(int $userId, string $message, string $heading = 'Zkušebny'): bool
    {
        if (self::config('push_enabled') !== '1') {
            return false;
        }

        $appId  = self::config('onesignal_app_id');
        $apiKey = self::config('onesignal_api_key');

        if ($appId === '' || $apiKey === '') {
            return false;
        }

        $db     = self::db();
        $query  = $db->getQuery(true)
            ->select($db->quoteName('player_id'))
            ->from($db->quoteName('#__zkusebny_push'))
            ->where($db->quoteName('user_id') . ' = :uid')
            ->bind(':uid', $userId, \Joomla\Database\ParameterType::INTEGER);
        $player = $db->setQuery($query)->loadResult();

        if (!$player) {
            return false;
        }

        $payload = json_encode([
            'app_id'             => $appId,
            'include_player_ids' => [$player],
            'contents'           => ['cs' => $message, 'en' => $message],
            'headings'           => ['cs' => $heading, 'en' => $heading],
        ]);

        try {
            $response = HttpFactory::getHttp()->post(
                'https://onesignal.com/api/v1/notifications',
                $payload,
                [
                    'Content-Type'  => 'application/json; charset=utf-8',
                    'Authorization' => 'Basic ' . $apiKey,
                ],
                10
            );

            return $response->getStatusCode() === 200;
        } catch (\Throwable $e) {
            Log::add('com_zkusebny push: ' . $e->getMessage(), Log::WARNING, 'com_zkusebny');

            return false;
        }
    }

    /** Pošle e-mail, SMS a push jednomu uživateli. */
    public static function notifyUser(User $user, string $subject, string $message, string $smsKey = '', int $reservationId = 0): void
    {
        self::sendUserMail($user, $subject, $message);
        self::sendUserSms($user, $message, $smsKey, $reservationId);
        self::sendPush((int) $user->id, $message, $subject);
    }

    /** Notifikace po vytvoření rezervace (web, API i administrace). */
    public static function reservationCreated(object $reservation): void
    {
        $user  = self::user((int) $reservation->user_id);
        $room  = RoomHelper::get((int) $reservation->room_id);
        $label = RoomHelper::label($room);
        $title = $room ? $room->title : '?';
        $hours = (int) $reservation->paid_hours;

        self::sendUserMail(
            $user,
            Text::_('COM_ZKUSEBNY_EMAIL_NEW_SUBJECT'),
            \sprintf(Text::_('COM_ZKUSEBNY_EMAIL_NEW_BODY'), $user->name, $label, self::formatDate($reservation->slot_start, $user), $hours)
        );

        self::sendMail(
            self::adminEmail(),
            Text::_('COM_ZKUSEBNY_EMAIL_ADMIN_SUBJECT'),
            \sprintf(Text::_('COM_ZKUSEBNY_EMAIL_ADMIN_BODY'), $label, self::formatDate($reservation->slot_start), $hours)
        );

        self::sendUserSms($user, Text::sprintf('COM_ZKUSEBNY_SMS_NEW', $title, self::formatDate($reservation->slot_start, $user)), 'zk-new-' . (int) $reservation->id, (int) $reservation->id);
        self::sendAdminSms(Text::sprintf('COM_ZKUSEBNY_SMS_ADMIN_NEW', $title, self::formatDate($reservation->slot_start)), (int) $reservation->id);
    }

    /** Notifikace po zrušení rezervace (web, API i administrace). */
    public static function reservationCancelled(object $reservation): void
    {
        $user  = self::user((int) $reservation->user_id);
        $room  = RoomHelper::get((int) $reservation->room_id);
        $label = RoomHelper::label($room);

        self::sendUserMail(
            $user,
            Text::_('COM_ZKUSEBNY_EMAIL_CANCEL_SUBJECT'),
            \sprintf(Text::_('COM_ZKUSEBNY_EMAIL_CANCEL_BODY'), $user->name, $label, self::formatDate($reservation->slot_start, $user))
        );

        $adminBody = \sprintf(Text::_('COM_ZKUSEBNY_EMAIL_ADMIN_CANCEL_BODY'), $user->name, $label, self::formatDate($reservation->slot_start));

        if ((int) ($reservation->payment_status ?? 0) === 1 && (float) ($reservation->price ?? 0) > 0) {
            $adminBody .= "\n\n" . Text::sprintf('COM_ZKUSEBNY_EMAIL_ADMIN_CANCEL_REFUND', number_format((float) $reservation->price, 2, ',', ' '), (string) ($reservation->payment_trans_id ?? '-'));
        }

        self::sendMail(self::adminEmail(), Text::_('COM_ZKUSEBNY_EMAIL_ADMIN_CANCEL_SUBJECT'), $adminBody);

        self::sendPush((int) $user->id, Text::sprintf('COM_ZKUSEBNY_PUSH_CANCELLED', $room ? $room->title : '?', self::formatDate($reservation->slot_start, $user)));
    }
}
