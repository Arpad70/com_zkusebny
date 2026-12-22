<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Administrator\Table;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Zkusebny\Component\Zkusebny\Administrator\Helper\RoomHelper;

/** Zkušebna: vlastní relé Shelly, vlastní čtečka QR a volitelně vlastní cena a čas na odchod. */
class RoomTable extends Table
{
    public function __construct(DatabaseInterface $db)
    {
        parent::__construct('#__zkusebny_rooms', 'id', $db);
    }

    public function check()
    {
        $this->title       = trim((string) $this->title);
        $this->shelly_ip   = trim((string) $this->shelly_ip);
        $this->reader_key  = trim((string) $this->reader_key);
        $this->location_id = (int) $this->location_id;

        if ($this->title === '') {
            $this->setError(Text::_('COM_ZKUSEBNY_ERROR_TITLE_REQUIRED'));

            return false;
        }

        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__zkusebny_locations'))
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':id', $this->location_id, ParameterType::INTEGER);

        if ($this->location_id <= 0 || !(int) $db->setQuery($query)->loadResult()) {
            $this->setError(Text::_('COM_ZKUSEBNY_ERROR_INVALID_LOCATION'));

            return false;
        }

        // Prázdné pole = výchozí hodnota z Nastavení.
        $this->price_per_hour = self::nullableNumber($this->price_per_hour, false);
        $this->packup_minutes = self::nullableNumber($this->packup_minutes, true);

        if (($this->price_per_hour !== null && $this->price_per_hour < 0)
            || ($this->packup_minutes !== null && ($this->packup_minutes < 0 || $this->packup_minutes > 240))) {
            $this->setError(Text::_('COM_ZKUSEBNY_ERROR_INVALID_NUMBER'));

            return false;
        }

        if ($this->shelly_ip !== '' && !preg_match('/^[A-Za-z0-9.\-]+(:[0-9]{1,5})?$/', $this->shelly_ip)) {
            $this->setError(Text::_('COM_ZKUSEBNY_ERROR_INVALID_SHELLY'));

            return false;
        }

        // Klíč čtečky: prázdný nebo "generate" = vygenerovat nový. Každá čtečka má vlastní klíč,
        // podle něj API pozná, u kterých dveří se kód skenuje.
        if ($this->reader_key === '' || strtolower($this->reader_key) === 'generate') {
            $this->reader_key = bin2hex(random_bytes(24));
        }

        if (\strlen($this->reader_key) < 16 || \strlen($this->reader_key) > 64) {
            $this->setError(Text::_('COM_ZKUSEBNY_ERROR_READER_KEY_LENGTH'));

            return false;
        }

        $id    = (int) $this->id;
        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__zkusebny_rooms'))
            ->where($db->quoteName('reader_key') . ' = :key')
            ->where($db->quoteName('id') . ' <> :id')
            ->bind(':key', $this->reader_key)
            ->bind(':id', $id, ParameterType::INTEGER);

        if ((int) $db->setQuery($query)->loadResult() > 0) {
            $this->setError(Text::_('COM_ZKUSEBNY_ERROR_READER_KEY_DUPLICATE'));

            return false;
        }

        if (!$id && empty($this->ordering)) {
            $this->ordering = $this->getNextOrder($db->quoteName('location_id') . ' = ' . $this->location_id);
        }

        return true;
    }

    /** Ukládá i NULL, aby šlo vlastní cenu / čas na odchod vrátit na výchozí hodnotu. */
    public function store($updateNulls = true)
    {
        $result = parent::store($updateNulls);
        RoomHelper::clearCache();

        return $result;
    }

    /** Zkušebnu s rezervacemi nelze smazat (přišli bychom o historii); stačí ji nezveřejnit. */
    public function delete($pk = null)
    {
        $pk    = (int) ($pk ?? $this->id);
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__zkusebny_reservations'))
            ->where($db->quoteName('room_id') . ' = :id')
            ->bind(':id', $pk, ParameterType::INTEGER);

        if ((int) $db->setQuery($query)->loadResult() > 0) {
            $this->setError(Text::_('COM_ZKUSEBNY_ERROR_ROOM_HAS_RESERVATIONS'));

            return false;
        }

        $result = parent::delete($pk);
        RoomHelper::clearCache();

        return $result;
    }

    private static function nullableNumber($value, bool $int)
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        $value = str_replace(',', '.', trim((string) $value));

        if (!is_numeric($value)) {
            return -1;
        }

        return $int ? (int) $value : round((float) $value, 2);
    }
}
