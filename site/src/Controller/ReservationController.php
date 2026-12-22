<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Site\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Language\Text;
use Zkusebny\Component\Zkusebny\Administrator\Helper\ComgateHelper;
use Zkusebny\Component\Zkusebny\Administrator\Helper\ZkusebnyHelper;

/**
 * Vytvoření rezervace z webu. Validaci a nastavení systémových polí dělá model,
 * notifikace se posílají jen po úspěšném uložení (postSaveHook).
 */
class ReservationController extends FormController
{
    protected $view_item = 'reservation';

    protected $view_list = 'myreservations';

    protected function allowAdd($data = [])
    {
        return !$this->app->getIdentity()->guest;
    }

    protected function allowEdit($data = [], $key = 'id')
    {
        // Úprava existujících rezervací z webu není podporovaná.
        return false;
    }

    protected function postSaveHook(BaseDatabaseModel $model, $validData = [])
    {
        $id = (int) $model->getState($model->getName() . '.id');

        if (!$id) {
            return;
        }

        $table = $model->getTable();

        if (!$table->load($id)) {
            return;
        }

        $reservation = (object) $table->getProperties();
        ZkusebnyHelper::reservationCreated($reservation);

        // Rovnou na platební bránu; QR kód přijde e-mailem po zaplacení.
        try {
            $url = ComgateHelper::startPayment($reservation, $this->app->getIdentity());

            if ($url !== null) {
                $this->setRedirect($url);
            } else {
                $this->setMessage(Text::_('COM_ZKUSEBNY_RESERVATION_CONFIRMED_ACCESS_SENT'));
            }
        } catch (\RuntimeException $e) {
            $this->setMessage(Text::_('COM_ZKUSEBNY_PAYMENT_START_FAILED'), 'warning');
        }
    }
}
