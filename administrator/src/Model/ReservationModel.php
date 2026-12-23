<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Administrator\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\Database\ParameterType;
use Zkusebny\Component\Zkusebny\Administrator\Helper\ShellyHelper;
use Zkusebny\Component\Zkusebny\Administrator\Helper\ZkusebnyHelper;

class ReservationModel extends AdminModel
{
    public function getTable($name = 'Reservation', $prefix = 'Administrator', $options = [])
    {
        return parent::getTable($name, $prefix, $options);
    }

    public function getForm($data = [], $loadData = true)
    {
        $form = $this->loadForm('com_zkusebny.reservation', 'reservation', ['control' => 'jform', 'load_data' => $loadData]);

        return empty($form) ? false : $form;
    }

    protected function loadFormData()
    {
        $data = \Joomla\CMS\Factory::getApplication()->getUserState('com_zkusebny.edit.reservation.data', []);

        return empty($data) ? $this->getItem() : $data;
    }

    /**
     * Uložení z administrace. Při změně termínu se vynulují příznaky notifikací,
     * při přepnutí na Zrušeno se doplní čas zrušení.
     */
    public function save($data)
    {
        $id  = (int) ($data['id'] ?? 0);
        $old = null;

        if ($id) {
            $table = $this->getTable();

            if ($table->load($id)) {
                $old = $table;
            }
        }

        $slotChanged = !$old
            || $old->slot_start !== ($data['slot_start'] ?? null)
            || (int) $old->paid_hours !== (int) ($data['paid_hours'] ?? 0);

        if ($old && $slotChanged) {
            $data['reminded']       = 0;
            $data['start_notified'] = 0;
            $data['notified']       = 0;
        }

        if ((int) ($data['state'] ?? 1) === ZkusebnyHelper::STATE_CANCELLED && (!$old || (int) $old->state !== ZkusebnyHelper::STATE_CANCELLED)) {
            $data['canceled_at'] = ZkusebnyHelper::nowSql();
        }

        if ((int) ($data['payment_status'] ?? 0) === 1 && (!$old || (int) $old->payment_status !== 1)) {
            $data['paid_at'] = ZkusebnyHelper::nowSql();
        }

        return parent::save($data);
    }

    /**
     * Zruší aktivní rezervaci.
     *
     * @param   int       $id            ID rezervace
     * @param   int|null  $userId        pokud je zadáno, musí rezervace patřit tomuto uživateli
     * @param   bool      $allowRunning  povolit zrušení už běžící rezervace (jen administrace);
     *                                   místnost se pak hned zamkne
     *
     * @return  object|false  zrušená rezervace, nebo false (důvod v getError())
     */
    public function cancel(int $id, ?int $userId = null, bool $allowRunning = false)
    {
        $db     = $this->getDatabase();
        $active = ZkusebnyHelper::STATE_ACTIVE;

        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__zkusebny_reservations'))
            ->where($db->quoteName('id') . ' = :id')
            ->where($db->quoteName('state') . ' = :state')
            ->bind(':id', $id, ParameterType::INTEGER)
            ->bind(':state', $active, ParameterType::INTEGER);

        if ($userId !== null) {
            $query->where($db->quoteName('user_id') . ' = :uid')
                ->bind(':uid', $userId, ParameterType::INTEGER);
        }

        $reservation = $db->setQuery($query)->loadObject();

        if (!$reservation) {
            $this->setError(Text::_('COM_ZKUSEBNY_RESERVATION_NOT_FOUND'));

            return false;
        }

        $now     = ZkusebnyHelper::nowSql();
        $running = $reservation->unlock_time !== null && $reservation->unlock_time <= $now;

        if ($running && !$allowRunning) {
            $this->setError(Text::_('COM_ZKUSEBNY_RESERVATION_ALREADY_STARTED'));

            return false;
        }

        $cancelled = ZkusebnyHelper::STATE_CANCELLED;
        $update    = $db->getQuery(true)
            ->update($db->quoteName('#__zkusebny_reservations'))
            ->set($db->quoteName('updated_at') . ' = UTC_TIMESTAMP()')
            ->set($db->quoteName('state') . ' = :cancelled')
            ->set($db->quoteName('canceled_at') . ' = :now')
            ->where($db->quoteName('id') . ' = :id')
            ->where($db->quoteName('state') . ' = :state')
            ->bind(':cancelled', $cancelled, ParameterType::INTEGER)
            ->bind(':now', $now)
            ->bind(':id', $id, ParameterType::INTEGER)
            ->bind(':state', $active, ParameterType::INTEGER);

        // Uživatel smí zrušit jen rezervaci, která ještě nezačala (atomicky i vůči cronu).
        if (!$allowRunning) {
            $update->where($db->quoteName('unlock_time') . ' > :now2')->bind(':now2', $now);
        }

        $db->setQuery($update)->execute();

        if ($db->getAffectedRows() < 1) {
            $this->setError(Text::_('COM_ZKUSEBNY_RESERVATION_NOT_FOUND'));

            return false;
        }

        // Běžící rezervace zrušená adminem: cron ji už nevybere, zamkneme hned.
        if ($running && $reservation->real_end > $now && !ShellyHelper::endSession(\Zkusebny\Component\Zkusebny\Administrator\Helper\RoomHelper::get((int) $reservation->room_id))) {
            $this->setError(Text::_('COM_ZKUSEBNY_ERROR_DEVICE'));
        }

        $reservation->state       = $cancelled;
        $reservation->canceled_at = $now;

        return $reservation;
    }
}
