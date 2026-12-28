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
use Joomla\CMS\Uri\Uri;
use Joomla\Database\ParameterType;
use Joomla\CMS\User\User;

/**
 * Platby přes Comgate REST API v2 (https://apidoc.comgate.cz/api/rest/).
 *
 * Stav platby se vždy ověřuje dotazem na API – push notifikace ani návrat
 * zákazníka samy o sobě platbu nepotvrzují.
 */
abstract class ComgateHelper
{
    private const BASE = 'https://payments.comgate.cz/v2.0';

    public static function isConfigured(): bool
    {
        return ZkusebnyHelper::config('comgate_merchant') !== '' && ZkusebnyHelper::config('comgate_secret') !== '';
    }

    /**
     * Zahájí (nebo obnoví) platbu rezervace.
     *
     * @return string|null  URL platební brány; null = platba není potřeba (cena 0), rezervace je zaplacená
     *
     * @throws \RuntimeException
     */
    public static function startPayment(object $reservation, User $user): ?string
    {
        if ((int) $reservation->payment_status === 1) {
            return null;
        }

        if ((float) $reservation->price <= 0) {
            AccessHelper::markPaid((int) $reservation->id);

            return null;
        }

        if (!self::isConfigured()) {
            self::logFailure('Payment configuration is missing; reservation=' . (int) $reservation->id);
            throw new \RuntimeException('Platební brána není nastavená.');
        }

        // Rozpracovanou platbu znovu použijeme (Comgate doporučuje uložit celé redirect URL).
        if (!empty($reservation->payment_trans_id) && !empty($reservation->payment_redirect)) {
            $status = self::getStatus($reservation->payment_trans_id)['status'];

            if ($status === 'PAID') {
                AccessHelper::markPaid((int) $reservation->id, $reservation->payment_trans_id);

                return null;
            }

            if ($status === 'PENDING') {
                return $reservation->payment_redirect;
            }
        }

        $returnUrl = self::siteRoot() . 'index.php?option=com_zkusebny&task=payment.return&id=' . (int) $reservation->id;
        $payment   = self::createPayment($reservation, $user, $returnUrl);

        $db    = ZkusebnyHelper::db();
        $id    = (int) $reservation->id;
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__zkusebny_reservations'))
            ->set($db->quoteName('updated_at') . ' = UTC_TIMESTAMP()')
            ->set($db->quoteName('payment_trans_id') . ' = :tid')
            ->set($db->quoteName('payment_redirect') . ' = :url')
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':tid', $payment['transId'])
            ->bind(':url', $payment['redirect'])
            ->bind(':id', $id, ParameterType::INTEGER);
        $db->setQuery($query)->execute();

        return $payment['redirect'];
    }

    /** Adresa webu (i když se volá z API aplikace). */
    public static function siteRoot(): string
    {
        return preg_replace('#/api/?$#', '', rtrim(Uri::root(), '/')) . '/';
    }

    /** Adresa pro push notifikace, kterou je potřeba zadat v portálu Comgate. */
    public static function pushUrl(): string
    {
        return self::siteRoot() . 'index.php?option=com_zkusebny&task=payment.notify&format=raw';
    }

    /**
     * Založí platbu pro rezervaci.
     *
     * @return array{transId: string, redirect: string}
     *
     * @throws \RuntimeException
     */
    public static function createPayment(object $reservation, User $user, string $returnUrl): array
    {
        // Comgate accepts expiration times between 30 minutes and 7 days.
        $timeout = min(10080, max(30, (int) ZkusebnyHelper::config('payment_timeout_minutes', '30')));

        $payload = [
            'merchant'      => ZkusebnyHelper::config('comgate_merchant'),
            'test'          => ZkusebnyHelper::config('comgate_test', '1') === '1',
            'price'         => (int) round((float) $reservation->price * 100),
            'curr'          => 'CZK',
            'label'         => mb_substr('Rezervace ' . (int) $reservation->id, 0, 16),
            'refId'         => (string) (int) $reservation->id,
            'method'        => 'ALL',
            'prepareOnly'   => true,
            'email'         => (string) $user->email,
            'fullName'      => (string) $user->name,
            'country'       => 'CZ',
            'lang'          => 'cs',
            'category'      => 'OTHER',
            'delivery'      => 'ELECTRONIC_DELIVERY',
            'expirationTime' => $timeout . 'm',
            'url_paid'      => $returnUrl,
            'url_cancelled' => $returnUrl,
            'url_pending'   => $returnUrl,
        ];

        $response = self::request('POST', '/payment.json', $payload);

        if ((int) ($response['code'] ?? -1) !== 0 || empty($response['transId']) || empty($response['redirect'])) {
            self::logFailure('Invalid create response; reservation=' . (int) $reservation->id
                . '; code=' . (int) ($response['code'] ?? -1));
            throw new \RuntimeException('Comgate: ' . ($response['message'] ?? 'neznámá chyba') . ' (kód ' . ($response['code'] ?? '?') . ')');
        }

        return ['transId' => (string) $response['transId'], 'redirect' => (string) $response['redirect']];
    }

    /**
     * Stav platby: PENDING, AUTHORIZED, PAID nebo CANCELLED.
     *
     * @return array{status: string, refId: string, price: int, test: bool}
     *
     * @throws \RuntimeException
     */
    public static function getStatus(string $transId): array
    {
        if (!preg_match('/^[A-Za-z0-9-]{1,32}$/', $transId)) {
            throw new \RuntimeException('Comgate: neplatné transId');
        }

        $response = self::request('GET', '/payment/transId/' . rawurlencode($transId) . '.json');

        if ((int) ($response['code'] ?? -1) !== 0 || empty($response['status'])) {
            self::logFailure('Invalid status response; code=' . (int) ($response['code'] ?? -1));
            throw new \RuntimeException('Comgate: ' . ($response['message'] ?? 'neznámá chyba') . ' (kód ' . ($response['code'] ?? '?') . ')');
        }

        $test   = ($response['test'] ?? 'false') === true || ($response['test'] ?? '') === 'true';
        $status = strtoupper((string) $response['status']);

        // Testovací platba se v ostrém režimu nepočítá jako zaplacená.
        if ($test && $status === 'PAID' && ZkusebnyHelper::config('comgate_test', '1') !== '1') {
            Log::add('com_zkusebny Comgate: testovací platba ' . $transId . ' v ostrém režimu ignorována', Log::WARNING, 'com_zkusebny');
            $status = 'TEST_REJECTED';
        }

        return [
            'status' => $status,
            'refId'  => (string) ($response['refId'] ?? ''),
            'price'  => (int) ($response['price'] ?? 0),
            'test'   => $test,
        ];
    }

    private static function request(string $method, string $path, ?array $payload = null): array
    {
        $headers = [
            'Authorization' => 'Basic ' . base64_encode(ZkusebnyHelper::config('comgate_merchant') . ':' . ZkusebnyHelper::config('comgate_secret')),
            'Accept'        => 'application/json',
        ];

        try {
            $http = HttpFactory::getHttp();

            if ($method === 'POST') {
                $headers['Content-Type'] = 'application/json';
                $response = $http->post(self::BASE . $path, json_encode($payload, JSON_UNESCAPED_UNICODE), $headers, 20);
            } else {
                $response = $http->get(self::BASE . $path, $headers, 20);
            }
        } catch (\Throwable $e) {
            // Transport exception messages can contain request headers or credentials.
            self::logFailure('Transport failure; method=' . $method . '; exception=' . get_class($e));

            throw new \RuntimeException('Comgate není dostupný.', 0, $e);
        }

        $body = json_decode((string) $response->getBody(), true);

        if (!\is_array($body)) {
            self::logFailure('Invalid JSON response; method=' . $method . '; HTTP=' . $response->getStatusCode());

            throw new \RuntimeException('Comgate vrátil neplatnou odpověď (HTTP ' . $response->getStatusCode() . ').');
        }

        if ($response->getStatusCode() < 200 || $response->getStatusCode() >= 300) {
            self::logFailure('HTTP failure; method=' . $method . '; HTTP=' . $response->getStatusCode()
                . '; code=' . (int) ($body['code'] ?? -1));

            throw new \RuntimeException('Comgate vrátil chybu HTTP ' . $response->getStatusCode() . '.');
        }

        return $body;
    }

    private static function logFailure(string $message): void
    {
        try {
            Log::addLogger(['text_file' => 'com_zkusebny.payments.php'], Log::ALL, ['com_zkusebny.payment']);
            Log::add($message, Log::ERROR, 'com_zkusebny.payment');
        } catch (\Throwable $e) {
            // Logging must not interrupt reservation handling when the log directory is unwritable.
        }
    }
}
