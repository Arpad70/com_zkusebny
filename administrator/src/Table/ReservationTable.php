<?php

/**
 * @package     com_zkusebny
 * @license     GPL-2.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Administrator\Table;

\defined('_JEXEC') or die;

use Joomla\CMS\Date\Date;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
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

        if ($this->state === null || $this->state === '') {
            $this->state = ZkusebnyHelper::STATE_ACTIVE;
        }

        if ((int) $this->state === ZkusebnyHelper::STATE_ACTIVE && $this->overlapsExisting()) {
            $this->setError(Text::_('COM_ZKUSEBNY_ERROR_SLOT_OVERLAP'));

            return false;
        }

        return parent::check();
    }

    /**
     * Překryv s jinou aktivní rezervací. Mezi rezervacemi musí zůstat čas na odchod
     * (packup_minutes z nastavení), další rezervace tedy smí začít nejdřív po jeho uplynutí.
     */
    private function overlapsExisting(): bool
    {
        $db     = $this->getDatabase();
        $id     = (int) $this->id;
        $active = ZkusebnyHelper::STATE_ACTIVE;
        $buffer = max(0, (int) ZkusebnyHelper::config('packup_minutes', '15')) * 60;
        $start  = (new Date('@' . ((new Date($this->slot_start, 'UTC'))->toUnix() - $buffer)))->toSql();
        $end    = (new Date('@' . ((new Date($this->slot_end, 'UTC'))->toUnix() + $buffer)))->toSql();

        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__zkusebny_reservations'))
            ->where($db->quoteName('state') . ' = :state')
            ->where($db->quoteName('id') . ' != :id')
            ->where($db->quoteName('slot_start') . ' < :end')
            ->where($db->quoteName('slot_end') . ' > :start')
            ->bind(':state', $active, ParameterType::INTEGER)
            ->bind(':id', $id, ParameterType::INTEGER)
            ->bind(':end', $end)
            ->bind(':start', $start);

        return (int) $db->setQuery($query)->loadResult() > 0;
    }
}
