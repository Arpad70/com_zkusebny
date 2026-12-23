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
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\Database\ParameterType;

/**
 * Historie odeslaných SMS a doručenky z TopSMS.
 *
 * Každá odeslaná SMS se zapíše do #__zkusebny_sms i s ID zprávy od TopSMS.
 * TopSMS pak na webhook pošle konečný stav (delivered / failed / expired),
 * podle ID zprávy se dohledá záznam a stav se uloží. Při nedoručení dostane
 * správce e-mail.
 *
 * Webhook: https://www.topsms.cz/api-integrace/webhooky
 */
abstract class SmsHelper
{
    /** TopSMS zprávu přijalo, čeká se na doručenku. */
    public const STATUS_SENT = 'sent';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_FAILED = 'failed';

    public const STATUS_EXPIRED = 'expired';

    /** TopSMS zprávu nepřijalo (chybné údaje, kredit, číslo…), nic se neodeslalo. */
    public const STATUS_ERROR = 'error';

    /** Konečné stavy, které posílá webhook. */
    private const FINAL_STATUSES = [self::STATUS_DELIVERED, self::STATUS_FAILED, self::STATUS_EXPIRED];

    public static function webhookUrl(): string
    {
        return ComgateHelper::siteRoot() . 'index.php?option=com_zkusebny&task=sms.webhook&format=raw';
    }

    /**
     * Zapíše odeslanou (nebo neodeslanou) SMS do historie.
     *
     * @param  array  $response  odpověď TopSMS na odeslání (id, smsCount, price) nebo chyba (code, error)
     */
    public static function record(string $phone, string $message, string $status, array $response = [], int $reservationId = 0, int $userId = 0): void
    {
        $db  = ZkusebnyHelper::db();
        $row = (object) [
            'reservation_id' => $reservationId ?: null,
            'user_id'        => $userId ?: null,
            'phone'          => mb_substr($phone, 0, 20),
            'message'        => $message,
            'topsms_id'      => isset($response['id']) ? mb_substr((string) $response['id'], 0, 64) : null,
            'status'         => $status,
            'error_code'     => isset($response['code']) ? mb_substr((string) $response['code'], 0, 50) : null,
            'error_message'  => isset($response['error']) ? mb_substr((string) $response['error'], 0, 255) : null,
            'sms_count'      => isset($response['smsCount']) ? (int) $response['smsCount'] : null,
            'price'          => isset($response['price']) ? (float) $response['price'] : null,
            'created_at'     => (new Date())->toSql(),
        ];

        try {
            $db->insertObject('#__zkusebny_sms', $row);
        } catch (\Throwable $e) {
            // Historie nesmí zablokovat odeslání SMS (např. před migrací databáze).
            Log::add('com_zkusebny SMS historie: ' . $e->getMessage(), Log::WARNING, 'com_zkusebny');
        }
    }

    /** SMS k rezervaci, nejnovější první. */
    public static function forReservation(int $reservationId): array
    {
        if (!$reservationId) {
            return [];
        }

        $db    = ZkusebnyHelper::db();
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__zkusebny_sms'))
            ->where($db->quoteName('reservation_id') . ' = :rid')
            ->bind(':rid', $reservationId, ParameterType::INTEGER)
            ->order($db->quoteName('id') . ' DESC');

        return $db->setQuery($query)->loadObjectList() ?: [];
    }

    /**
     * Zpracuje doručenku z TopSMS.
     *
     * @param   string  $body       surové tělo požadavku (podpis se počítá z něj)
     * @param   string  $signature  hlavička X-TopSMS-Signature ("sha256=<hex>")
     *
     * @return  int  HTTP kód odpovědi; 2xx = TopSMS už neopakuje
     */
    public static function handleWebhook(string $body, string $signature): int
    {
        $secret = ZkusebnyHelper::config('topsms_webhook_secret');

        if ($secret === '') {
            Log::add('com_zkusebny SMS webhook: není nastavený tajný klíč webhooku', Log::WARNING, 'com_zkusebny');

            return 403;
        }

        $expected = hash_hmac('sha256', $body, $secret);
        $given    = strtolower(trim($signature));

        if (str_starts_with($given, 'sha256=')) {
            $given = substr($given, 7);
        }

        if ($given === '' || !hash_equals($expected, $given)) {
            Log::add('com_zkusebny SMS webhook: neplatný podpis', Log::WARNING, 'com_zkusebny');

            return 401;
        }

        $data = json_decode($body, true);

        if (!\is_array($data) || ($data['event'] ?? '') !== 'sms.status' || empty($data['id'])) {
            return 400;
        }

        $status = (string) ($data['status'] ?? '');

        // Jiné než konečné stavy nepotřebujeme; 200, aby TopSMS neopakovalo.
        if (!\in_array($status, self::FINAL_STATUSES, true)) {
            return 200;
        }

        $topsmsId = mb_substr((string) $data['id'], 0, 64);
        $statusAt = self::utc($status === self::STATUS_DELIVERED ? ($data['deliveredAt'] ?? null) : ($data['failedAt'] ?? null));
        $errCode  = isset($data['errorCode']) ? mb_substr((string) $data['errorCode'], 0, 50) : null;
        $errMsg   = isset($data['errorMessage']) ? mb_substr((string) $data['errorMessage'], 0, 255) : null;
        $sent     = self::STATUS_SENT;

        $db    = ZkusebnyHelper::db();
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__zkusebny_sms'))
            ->set($db->quoteName('status') . ' = :status')
            ->set($db->quoteName('status_at') . ' = :at')
            ->where($db->quoteName('topsms_id') . ' = :tid')
            // Jen první konečný stav; opakovaný webhook nic nezmění a nepošle další e-mail.
            ->where($db->quoteName('status') . ' = :sent')
            ->bind(':status', $status)
            ->bind(':at', $statusAt)
            ->bind(':tid', $topsmsId)
            ->bind(':sent', $sent);

        if ($errCode !== null) {
            $query->set($db->quoteName('error_code') . ' = :code')->bind(':code', $errCode);
        }

        if ($errMsg !== null) {
            $query->set($db->quoteName('error_message') . ' = :msg')->bind(':msg', $errMsg);
        }

        $db->setQuery($query)->execute();

        if ($db->getAffectedRows() < 1) {
            // Neznámá zpráva (např. testovací webhook z dashboardu) nebo už zpracovaná.
            return 200;
        }

        if ($status !== self::STATUS_DELIVERED) {
            self::notifyAdminFailed($topsmsId);
        }

        return 200;
    }

    /** Pošle správci e-mail o nedoručené SMS. */
    private static function notifyAdminFailed(string $topsmsId): void
    {
        $db    = ZkusebnyHelper::db();
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__zkusebny_sms'))
            ->where($db->quoteName('topsms_id') . ' = :tid')
            ->bind(':tid', $topsmsId)
            ->order($db->quoteName('id') . ' DESC');

        $sms = $db->setQuery($query, 0, 1)->loadObject();

        if (!$sms) {
            return;
        }

        $reason = trim(($sms->error_code ?? '') . ($sms->error_message ? ': ' . $sms->error_message : ''));

        ZkusebnyHelper::sendMail(
            ZkusebnyHelper::adminEmail(),
            Text::_('COM_ZKUSEBNY_EMAIL_SMS_FAILED_SUBJECT'),
            Text::sprintf(
                'COM_ZKUSEBNY_EMAIL_SMS_FAILED_BODY',
                $sms->phone,
                Text::_('COM_ZKUSEBNY_SMS_STATUS_' . strtoupper($sms->status)),
                $reason !== '' ? $reason : '-',
                $sms->reservation_id ? '#' . (int) $sms->reservation_id : '-',
                $sms->message
            )
        );
    }

    /** ISO 8601 z TopSMS → SQL datum v UTC; bez data aktuální čas. */
    private static function utc(?string $iso): string
    {
        try {
            if (!empty($iso)) {
                return (new Date($iso))->toSql();
            }
        } catch (\Exception $e) {
            // Neplatné datum – použijeme aktuální čas.
        }

        return (new Date())->toSql();
    }
}
