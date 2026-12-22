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
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Zkusebny\Component\Zkusebny\Administrator\Helper\ZkusebnyHelper;

class CancelController extends BaseController
{
    public function cancel()
    {
        $this->checkToken('get');

        $user     = $this->app->getIdentity();
        $redirect = Route::_('index.php?option=com_zkusebny&view=myreservations', false);

        if ($user->guest) {
            $this->setRedirect($redirect, Text::_('COM_ZKUSEBNY_NOT_LOGGED_IN'), 'error');

            return;
        }

        /** @var \Zkusebny\Component\Zkusebny\Administrator\Model\ReservationModel $model */
        $model       = $this->getModel('Reservation', 'Administrator', ['ignore_request' => true]);
        $reservation = $model->cancel($this->input->getInt('id'), (int) $user->id);

        if (!$reservation) {
            $this->setRedirect($redirect, $model->getError(), 'error');

            return;
        }

        ZkusebnyHelper::reservationCancelled($reservation);

        $this->setRedirect($redirect, Text::_('COM_ZKUSEBNY_RESERVATION_CANCELLED'), 'success');
    }
}
