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
use Zkusebny\Component\Zkusebny\Administrator\Helper\AccessHelper;
use Zkusebny\Component\Zkusebny\Administrator\Helper\QrCode;
use Zkusebny\Component\Zkusebny\Administrator\Helper\ZkusebnyHelper;

/**
 * Vstupní QR kód vlastní zaplacené rezervace (obrázek PNG pro „Moje rezervace“).
 */
class AccessController extends BaseController
{
    public function qr()
    {
        $user = $this->app->getIdentity();
        $r    = AccessHelper::load($this->input->getInt('id'));

        if ($user->guest || !$r || (int) $r->user_id !== (int) $user->id
            || (int) $r->state !== ZkusebnyHelper::STATE_ACTIVE || (int) $r->payment_status !== 1 || empty($r->access_code)) {
            $this->app->setHeader('status', 404, true);
            $this->app->sendHeaders();
            $this->app->close();

            return;
        }

        $this->app->setHeader('Content-Type', 'image/png', true);
        $this->app->setHeader('Cache-Control', 'private, no-store', true);
        $this->app->sendHeaders();
        echo QrCode::png(AccessHelper::qrPayload($r->access_code), 8);
        $this->app->close();
    }
}
