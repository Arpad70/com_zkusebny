<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Site\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\BaseController;
use Zkusebny\Component\Zkusebny\Administrator\Helper\SmsHelper;

/**
 * Doručenky SMS z TopSMS (server–server).
 *
 * Adresu index.php?option=com_zkusebny&task=sms.webhook&format=raw je potřeba
 * zadat v dashboardu TopSMS u API klíče jako webhook URL. Požadavek je podepsaný
 * hlavičkou X-TopSMS-Signature (HMAC-SHA256 těla tajným klíčem webhooku).
 */
class SmsController extends BaseController
{
    public function webhook()
    {
        if (strtoupper($this->input->getMethod()) !== 'POST') {
            $this->respond(405, 'Method not allowed');
        }

        $body      = (string) file_get_contents('php://input');
        $signature = (string) $this->input->server->getString('HTTP_X_TOPSMS_SIGNATURE', '');
        $code      = SmsHelper::handleWebhook($body, $signature);

        $this->respond($code, $code === 200 ? 'OK' : 'Error');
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
