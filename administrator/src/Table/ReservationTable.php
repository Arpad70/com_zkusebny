<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Administrator\Table;

\defined('_JEXEC') or die;

use Joomla\CMS\Date\Date;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Zkusebny\Component\Zkusebny\Administrator\Helper\RoomHelper;
use Zkusebny\Component\Zkusebny\Administrator\Helper\ZkusebnyHelper;

class ReservationTable extends Table
{
    public const MIN_HOURS = 1;
    public const MAX_HOURS = 8;

    public function __construct(DatabaseInterface $db)
    {
        parent::__construct('#__zkusebny_reservations', 'id', $db);
    }

    /**
     * Validace a dopočítání odvozených časů. Všechny časy jsou v UTC.
     */
    public function check()
    {
        if ((int) $this->user_id <= 0) {
            $this->setError(Text::_('COM_ZKUSEBNY_INVALID_USER'));

            return false;
        }

        $this->room_id = (int) $this->room_id;

        if ($this->room_id <= 0 || !RoomHelper::get($this->room_id)) {
            $this->setError(Text::_('COM_ZKUSEBNY_INVALID_ROOM'));

            return false;
        }

        $this->paid_hours = (int) $this->paid_hours;

        if ($this->paid_hours < self::MIN_HOURS || $this->paid_hours > self::MAX_HOURS) {
            $this->setError(Text::_('COM_ZKUSEBNY_INVALID_HOURS'));

            return false;
        }

        try {
            $start = new Date((string) $this->slot_start, 'UTC');
        } catch (\Exception $e) {
            $start = null;
        }

        if (empty($this->slot_start) || !$start || $start->toUnix() <= 0) {
            $this->setError(Text::_('COM_ZKUSEBNY_INVALID_SLOT'));

            return false;
        }

        $seconds          = $this->paid_hours * 3600;
        $this->slot_start = $start->toSql();
        $this->slot_end   = (new Date('@' . ($start->toUnix() + $seconds)))->toSql();

        // Odemčení je vždy na začátku slotu, konec zaokrouhlený dolů na 5 minut.
        $this->unlock_time = $this->slot_start;
        $this->real_end    = (new Date('@' . (intdiv($start->toUnix() + $seconds, 300) * 300)))->toSql();

        // Cena se počítá, dokud rezervace není zaplacená; po zaplacení zůstává.
        if ((int) $this->payment_status !== 1) {
            $this->price = round($this->paid_hours * RoomHelper::pricePerHour(RoomHelper::get($this->room_id)), 2);
        }

        if ($this->state === null || $this->state === '') {
            $this->state = ZkusebnyHelper::STATE_ACTIVE;
        }

        // Překryv se kontroluje až ve store() pod zámkem, aby ho nešlo obejít souběžným odesláním.
        return parent::check();
    }

    /**
     * Uložení s kontrolou překryvu pod databázovým zámkem.
     *
     * Kontrola a zápis musí proběhnout jako jeden krok: jinak by dva souběžné
     * požadavky na stejný termín oba prošly kontrolou a uložily se oba.
     * GET_LOCK serializuje zápisy rezervací jedné zkušebny (web, API, administrace);
     * různé zkušebny se navzájem neblokují.
     */
    public function store($updateNulls = true)
    {
        $db   = $this->getDatabase();
        $lock = 'zkusebny_res_' . md5($db->setQuery('SELECT DATABASE()')->loadResult() . $db->getPrefix() . ':' . (int) $this->room_id);

        if ((int) $db->setQuery('SELECT GET_LOCK(' . $db->quote($lock) . ', 10)')->loadResult() !== 1) {
            $this->setError(Text::_('COM_ZKUSEBNY_ERROR_BUSY'));

            return false;
        }

        try {
            if ((int) $this->state === ZkusebnyHelper::STATE_ACTIVE && ($conflict = $this->findConflict())) {
                $packup = RoomHelper::packupMinutes(RoomHelper::get((int) $this->room_id));
                $this->setError(Text::sprintf(
                    'COM_ZKUSEBNY_ERROR_SLOT_OVERLAP_DETAIL',
                    ZkusebnyHelper::formatDate($conflict->slot_start),
                    ZkusebnyHelper::formatDate($conflict->slot_end, null, 'H:i'),
                    $packup
                ));

                return false;
            }

            // Časy v UTC jako ostatní sloupce; databázový výchozí čas by byl
            // v časovém pásmu připojení (systémové pásmo serveru).
            $now = (new Date())->toSql();

            if (empty($this->id)) {
                $this->created_at = $now;
            }

            $this->updated_at = $now;

            return parent::store($updateNulls);
        } finally {
            $db->setQuery('SELECT RELEASE_LOCK(' . $db->quote($lock) . ')')->loadResult();
        }
    }

    /**
     * Najde aktivní rezervaci téže zkušebny, se kterou se tato překrývá. Mezi rezervacemi musí
     * zůstat čas na odchod (packup_minutes), další tedy smí začít nejdřív po jeho uplynutí.
     */
    private function findConflict(): ?object
    {
        $db     = $this->getDatabase();
        $id     = (int) $this->id;
        $active = ZkusebnyHelper::STATE_ACTIVE;
        $roomId = (int) $this->room_id;
        $buffer = RoomHelper::packupMinutes(RoomHelper::get($roomId)) * 60;
        $start  = (new Date('@' . ((new Date($this->slot_start, 'UTC'))->toUnix() - $buffer)))->toSql();
        $end    = (new Date('@' . ((new Date($this->slot_end, 'UTC'))->toUnix() + $buffer)))->toSql();

        $query = $db->getQuery(true)
            ->select([$db->quoteName('id'), $db->quoteName('slot_start'), $db->quoteName('slot_end')])
            ->from($db->quoteName('#__zkusebny_reservations'))
            ->where($db->quoteName('room_id') . ' = :room')
            ->where($db->quoteName('state') . ' = :state')
            ->where($db->quoteName('id') . ' != :id')
            ->where($db->quoteName('slot_start') . ' < :end')
            ->where($db->quoteName('slot_end') . ' > :start')
            ->bind(':room', $roomId, ParameterType::INTEGER)
            ->bind(':state', $active, ParameterType::INTEGER)
            ->bind(':id', $id, ParameterType::INTEGER)
            ->bind(':end', $end)
            ->bind(':start', $start)
            ->order($db->quoteName('slot_start'));

        return $db->setQuery($query, 0, 1)->loadObject() ?: null;
    }
}
