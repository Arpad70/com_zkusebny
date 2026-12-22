<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Site\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\Date\Date;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\FormModel;

/**
 * Vytvoření rezervace přihlášeným uživatelem (web i API).
 */
class ReservationModel extends FormModel
{
    public function getForm($data = [], $loadData = true)
    {
        $form = $this->loadForm('com_zkusebny.reservation', 'reservation', ['control' => 'jform', 'load_data' => $loadData]);

        return empty($form) ? false : $form;
    }

    protected function loadFormData()
    {
        $app  = Factory::getApplication();
        $data = $app->getUserState('com_zkusebny.edit.reservation.data', []);

        // Předvybraná zkušebna z odkazu (&room_id=) nebo z nastavení položky menu.
        if (empty($data['room_id'])) {
            $roomId = $app->getInput()->getInt('room_id')
                ?: (method_exists($app, 'getParams') ? (int) $app->getParams()->get('room_id', 0) : 0);

            if ($roomId) {
                $data['room_id'] = $roomId;
            }
        }

        return $data;
    }

    /**
     * Uloží novou rezervaci aktuálního uživatele.
     *
     * Od klienta se bere jen room_id, slot_start (UTC, 'Y-m-d H:i:s'), paid_hours a notes.
     * Vše ostatní nastaví server; existující rezervaci touto cestou upravit nelze.
     */
    public function save($data)
    {
        $user = Factory::getApplication()->getIdentity();

        if (!$user || $user->guest) {
            $this->setError(Text::_('COM_ZKUSEBNY_NOT_LOGGED_IN'));

            return false;
        }

        try {
            $start = new Date((string) ($data['slot_start'] ?? ''), 'UTC');
        } catch (\Exception $e) {
            $start = null;
        }

        if (empty($data['slot_start']) || !$start) {
            $this->setError(Text::_('COM_ZKUSEBNY_INVALID_SLOT'));

            return false;
        }

        $roomId = (int) ($data['room_id'] ?? 0);

        if (!\Zkusebny\Component\Zkusebny\Administrator\Helper\RoomHelper::isBookable(\Zkusebny\Component\Zkusebny\Administrator\Helper\RoomHelper::get($roomId))) {
            $this->setError(Text::_('COM_ZKUSEBNY_INVALID_ROOM'));

            return false;
        }

        if ($start->toUnix() <= time()) {
            $this->setError(Text::_('COM_ZKUSEBNY_ERROR_SLOT_IN_PAST'));

            return false;
        }

        $clean = [
            'id'         => 0,
            'user_id'    => (int) $user->id,
            'room_id'    => $roomId,
            'slot_start' => $start->toSql(),
            'paid_hours' => (int) ($data['paid_hours'] ?? 0),
            'notes'      => isset($data['notes']) ? mb_substr(trim((string) $data['notes']), 0, 500) : null,
            'state'      => 1,
            // Nezaplacenou rezervaci po uplynutí lhůty zruší cron.
            'payment_deadline' => (new Date('@' . (time() + max(5, (int) \Zkusebny\Component\Zkusebny\Administrator\Helper\ZkusebnyHelper::config('payment_timeout_minutes', '30')) * 60)))->toSql(),
        ];

        $table = $this->getTable();

        if (!$table->save($clean)) {
            $this->setError($table->getError());

            return false;
        }

        $this->setState($this->getName() . '.id', (int) $table->id);

        return true;
    }

    public function getTable($name = 'Reservation', $prefix = 'Administrator', $options = [])
    {
        return $this->getMVCFactory()->createTable($name, $prefix, $options);
    }
}
