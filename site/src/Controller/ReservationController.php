<?php

/**
 * @package     com_zkusebny
 * @license     GPL-2.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Site\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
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

        if ($table->load($id)) {
            ZkusebnyHelper::reservationCreated((object) $table->getProperties());
        }
    }
}
