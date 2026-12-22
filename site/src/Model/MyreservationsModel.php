<?php

/**
 * @package     com_zkusebny
 * @license     GPL-2.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Site\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\ParameterType;

class MyreservationsModel extends BaseDatabaseModel
{
    public function getUserReservations(int $userId): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__zkusebny_reservations'))
            ->where($db->quoteName('user_id') . ' = :uid')
            ->bind(':uid', $userId, ParameterType::INTEGER)
            ->order($db->quoteName('slot_start') . ' DESC');

        return $db->setQuery($query)->loadObjectList() ?: [];
    }
}
