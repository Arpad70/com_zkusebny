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

/** Pobočka (adresa, na které je jedna nebo více zkušeben). */
class LocationTable extends Table
{
    public function __construct(DatabaseInterface $db)
    {
        parent::__construct('#__zkusebny_locations', 'id', $db);
    }

    public function check()
    {
        foreach (['title', 'street', 'city', 'zip'] as $f) {
            $this->$f = trim((string) $this->$f);
        }

        if ($this->title === '') {
            $this->setError(Text::_('COM_ZKUSEBNY_ERROR_TITLE_REQUIRED'));

            return false;
        }

        if (empty($this->id) && empty($this->ordering)) {
            $this->ordering = $this->getNextOrder();
        }

        return true;
    }

    /** Pobočku se zkušebnami nelze smazat (zkušebny by zůstaly bez adresy). */
    public function delete($pk = null)
    {
        $pk    = (int) ($pk ?? $this->id);
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__zkusebny_rooms'))
            ->where($db->quoteName('location_id') . ' = :id')
            ->bind(':id', $pk, ParameterType::INTEGER);

        if ((int) $db->setQuery($query)->loadResult() > 0) {
            $this->setError(Text::_('COM_ZKUSEBNY_ERROR_LOCATION_HAS_ROOMS'));

            return false;
        }

        return parent::delete($pk);
    }
}
