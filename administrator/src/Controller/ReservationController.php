<?php

/**
 * @package     com_zkusebny
 * @license     GPL-2.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Router\Route;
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

    /** Nová rezervace založená adminem: potvrzení zákazníkovi a adminovi. */
    protected function postSaveHook(BaseDatabaseModel $model, $validData = [])
    {
        if (!empty($validData['id'])) {
            return;
        }

        $id    = (int) $model->getState($model->getName() . '.id');
        $table = $model->getTable();

        if ($id && $table->load($id) && (int) $table->state === ZkusebnyHelper::STATE_ACTIVE) {
            ZkusebnyHelper::reservationCreated((object) $table->getProperties());
        }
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
