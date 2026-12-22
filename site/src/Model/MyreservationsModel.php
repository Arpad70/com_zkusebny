<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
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
            ->select([
                'a.*',
                $db->quoteName('r.title', 'room_title'),
                $db->quoteName('l.title', 'location_title'),
                $db->quoteName('l.street'),
                $db->quoteName('l.city'),
                $db->quoteName('l.zip'),
            ])
            ->from($db->quoteName('#__zkusebny_reservations', 'a'))
            ->join('LEFT', $db->quoteName('#__zkusebny_rooms', 'r'), $db->quoteName('r.id') . ' = ' . $db->quoteName('a.room_id'))
            ->join('LEFT', $db->quoteName('#__zkusebny_locations', 'l'), $db->quoteName('l.id') . ' = ' . $db->quoteName('r.location_id'))
            ->where($db->quoteName('a.user_id') . ' = :uid')
            ->bind(':uid', $userId, ParameterType::INTEGER)
            ->order($db->quoteName('a.slot_start') . ' DESC');

        return $db->setQuery($query)->loadObjectList() ?: [];
    }
}
