<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Site\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Zkusebny\Component\Zkusebny\Administrator\Helper\AccessHelper;
use Zkusebny\Component\Zkusebny\Administrator\Helper\ComgateHelper;
use Zkusebny\Component\Zkusebny\Administrator\Helper\ZkusebnyHelper;

/**
 * Platby rezervací přes Comgate.
 */
class PaymentController extends BaseController
{
    /** Zaplacení (nebo dokončení platby) vlastní rezervace z „Moje rezervace“. */
    public function pay()
    {
        $this->checkToken('get');

        $list        = Route::_('index.php?option=com_zkusebny&view=myreservations', false);
        $user        = $this->app->getIdentity();
        $reservation = AccessHelper::load($this->input->getInt('id'));

        if ($user->guest || !$reservation || (int) $reservation->user_id !== (int) $user->id
            || (int) $reservation->state !== ZkusebnyHelper::STATE_ACTIVE) {
            $this->setRedirect($list, Text::_('COM_ZKUSEBNY_RESERVATION_NOT_FOUND'), 'error');

            return;
        }

        try {
            $url = ComgateHelper::startPayment($reservation, $user);
        } catch (\RuntimeException $e) {
            $this->setRedirect($list, Text::_('COM_ZKUSEBNY_PAYMENT_START_FAILED'), 'error');

            return;
        }

        $this->setRedirect($url ?? $list, $url ? null : Text::_('COM_ZKUSEBNY_PAYMENT_ALREADY_PAID'));
    }

    /**
     * Návrat zákazníka z brány. Výsledek se ověřuje dotazem na Comgate,
     * parametrům v URL se nevěří.
     */
    public function return()
    {
        $list        = Route::_('index.php?option=com_zkusebny&view=myreservations', false);
        $reservation = AccessHelper::load($this->input->getInt('id'));

        if (!$reservation || empty($reservation->payment_trans_id)) {
            $this->setRedirect($list, Text::_('COM_ZKUSEBNY_RESERVATION_NOT_FOUND'), 'error');

            return;
        }

        if ((int) $reservation->payment_status === 1) {
            $this->setRedirect($list, Text::_('COM_ZKUSEBNY_PAYMENT_PAID'));

            return;
        }

        try {
            $status = ComgateHelper::getStatus($reservation->payment_trans_id)['status'];
        } catch (\RuntimeException $e) {
            $status = 'UNKNOWN';
        }

        switch ($status) {
            case 'PAID':
                AccessHelper::markPaid((int) $reservation->id, $reservation->payment_trans_id);
                $this->setRedirect($list, Text::_('COM_ZKUSEBNY_PAYMENT_PAID'));
                break;

            case 'CANCELLED':
                $this->setRedirect($list, Text::_('COM_ZKUSEBNY_PAYMENT_CANCELLED'), 'warning');
                break;

            default:
                $this->setRedirect($list, Text::_('COM_ZKUSEBNY_PAYMENT_PENDING'), 'notice');
        }
    }

    /**
     * Push notifikace od Comgate (server–server). Adresu je potřeba zadat v portálu
     * Comgate jako „URL pro předání výsledku“. Ověří se merchant a skutečný stav přes API.
     */
    public function notify()
    {
        $json = json_decode((string) file_get_contents('php://input'), true);
        $data = \is_array($json) ? $json : $this->input->post->getArray();

        $transId  = (string) ($data['transId'] ?? '');
        $refId    = (int) ($data['refId'] ?? 0);
        $merchant = (string) ($data['merchant'] ?? '');

        if ($transId === '' || !$refId || !hash_equals(ZkusebnyHelper::config('comgate_merchant'), $merchant)) {
            $this->respond(400, 'Bad request');
        }

        try {
            $status = ComgateHelper::getStatus($transId);
        } catch (\RuntimeException $e) {
            // Comgate notifikaci zopakuje.
            $this->respond(503, 'Retry');
        }

        if ((int) $status['refId'] !== $refId) {
            Log::add('com_zkusebny Comgate push: refId nesouhlasí (' . $transId . ')', Log::WARNING, 'com_zkusebny');
            $this->respond(400, 'Mismatch');
        }

        if ($status['status'] === 'PAID') {
            $reservation = AccessHelper::load($refId);

            if ($reservation && round((float) $reservation->price * 100) !== (float) $status['price']) {
                Log::add('com_zkusebny Comgate push: částka nesouhlasí u rezervace #' . $refId, Log::ERROR, 'com_zkusebny');
                $this->respond(400, 'Amount mismatch');
            }

            AccessHelper::markPaid($refId, $transId);
        }

        $this->respond(200, 'OK');
    }

    private function respond(int $code, string $body): never
    {
        $this->app->setHeader('status', $code, true);
        $this->app->setHeader('Content-Type', 'text/plain; charset=utf-8', true);
        $this->app->sendHeaders();
        echo $body;
        $this->app->close();

        exit;
    }
}
