<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Router\Route;
use Zkusebny\Component\Zkusebny\Administrator\Helper\AccessHelper;
use Zkusebny\Component\Zkusebny\Administrator\Helper\ZkusebnyHelper;

class ReservationController extends FormController
{
    protected $text_prefix = 'COM_ZKUSEBNY';

    protected $view_list = 'reservations';

    /** Zrušení rezervace z výpisu (stav Zrušeno, běžící rezervace se hned zamkne). */
    public function cancelReservation()
    {
        $this->checkToken('get');

        $redirect = Route::_('index.php?option=com_zkusebny&view=reservations', false);

        if (!$this->app->getIdentity()->authorise('core.edit.state', 'com_zkusebny')) {
            $this->setRedirect($redirect, Text::_('COM_ZKUSEBNY_PERMISSION_DENIED'), 'error');

            return false;
        }

        /** @var \Zkusebny\Component\Zkusebny\Administrator\Model\ReservationModel $model */
        $model       = $this->getModel();
        $reservation = $model->cancel($this->input->getInt('id'), null, true);

        if (!$reservation) {
            $this->setRedirect($redirect, $model->getError(), 'error');

            return false;
        }

        ZkusebnyHelper::reservationCancelled($reservation);

        if ($model->getError()) {
            $this->app->enqueueMessage($model->getError(), 'warning');
        }

        $this->setRedirect($redirect, Text::_('COM_ZKUSEBNY_RESERVATION_CANCELLED'));

        return true;
    }

    /**
     * Po uložení: nová aktivní rezervace dostane potvrzení, zaplacená rezervace
     * (i ručně označená, např. platba v hotovosti) jednou QR kód.
     */
    protected function postSaveHook(BaseDatabaseModel $model, $validData = [])
    {
        $id    = (int) $model->getState($model->getName() . '.id');
        $table = $model->getTable();

        if (!$id || !$table->load($id) || (int) $table->state !== ZkusebnyHelper::STATE_ACTIVE) {
            return;
        }

        if (empty($validData['id'])) {
            ZkusebnyHelper::reservationCreated((object) $table->getProperties());
        }

        if ((int) $table->payment_status === 1 && AccessHelper::sendAccess($id)) {
            $this->app->enqueueMessage(Text::_('COM_ZKUSEBNY_ACCESS_SENT'));
        }
    }

    /** Znovu poslat zákazníkovi e-mail s QR kódem. */
    public function resendAccess()
    {
        $this->checkToken('get');

        $redirect = Route::_('index.php?option=com_zkusebny&view=reservations', false);

        if (!$this->app->getIdentity()->authorise('core.edit', 'com_zkusebny')) {
            $this->setRedirect($redirect, Text::_('COM_ZKUSEBNY_PERMISSION_DENIED'), 'error');

            return false;
        }

        $ok = AccessHelper::sendAccess($this->input->getInt('id'), true);
        $this->setRedirect($redirect, Text::_($ok ? 'COM_ZKUSEBNY_ACCESS_SENT' : 'COM_ZKUSEBNY_ACCESS_SEND_FAILED'), $ok ? 'message' : 'error');

        return $ok;
    }

    protected function allowEdit($data = [], $key = 'id')
    {
        return $this->app->getIdentity()->authorise('core.edit', 'com_zkusebny');
    }

    protected function allowAdd($data = [])
    {
        return $this->app->getIdentity()->authorise('core.create', 'com_zkusebny');
    }

    public function getModel($name = 'Reservation', $prefix = 'Administrator', $config = ['ignore_request' => true])
    {
        return parent::getModel($name, $prefix, $config);
    }
}
