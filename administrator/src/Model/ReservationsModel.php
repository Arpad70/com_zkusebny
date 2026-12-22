<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Administrator\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;
use Zkusebny\Component\Zkusebny\Administrator\Helper\ZkusebnyHelper;

class ReservationsModel extends ListModel
{
    public function __construct($config = [], ?MVCFactoryInterface $factory = null)
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = [
                'id', 'a.id',
                'slot_start', 'a.slot_start',
                'search', 'state', 'payment_status', 'room_id', 'location_id', 'period',
            ];
        }

        parent::__construct($config, $factory);
    }

    protected function populateState($ordering = 'a.slot_start', $direction = 'DESC')
    {
        parent::populateState($ordering, $direction);
    }

    protected function getStoreId($id = '')
    {
        foreach (['search', 'state', 'payment_status', 'room_id', 'location_id', 'period'] as $f) {
            $id .= ':' . $this->getState('filter.' . $f);
        }

        return parent::getStoreId($id);
    }

    protected function getListQuery(): QueryInterface
    {
        $db = $this->getDatabase();

        $query = $db->getQuery(true)
            ->select([
                'a.*',
                $db->quoteName('u.name', 'user_name'),
                $db->quoteName('u.email', 'user_email'),
                $db->quoteName('r.title', 'room_title'),
                $db->quoteName('l.title', 'location_title'),
                $db->quoteName('l.city', 'location_city'),
            ])
            ->from($db->quoteName('#__zkusebny_reservations', 'a'))
            ->join('LEFT', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = ' . $db->quoteName('a.user_id'))
            ->join('LEFT', $db->quoteName('#__zkusebny_rooms', 'r'), $db->quoteName('r.id') . ' = ' . $db->quoteName('a.room_id'))
            ->join('LEFT', $db->quoteName('#__zkusebny_locations', 'l'), $db->quoteName('l.id') . ' = ' . $db->quoteName('r.location_id'));

        if (is_numeric($state = $this->getState('filter.state'))) {
            $state = (int) $state;
            $query->where($db->quoteName('a.state') . ' = :state')->bind(':state', $state, ParameterType::INTEGER);
        }

        if (is_numeric($paid = $this->getState('filter.payment_status'))) {
            $paid = (int) $paid;
            $query->where($db->quoteName('a.payment_status') . ' = :paid')->bind(':paid', $paid, ParameterType::INTEGER);
        }

        if ($roomId = (int) $this->getState('filter.room_id')) {
            $query->where($db->quoteName('a.room_id') . ' = :room')->bind(':room', $roomId, ParameterType::INTEGER);
        }

        if ($locationId = (int) $this->getState('filter.location_id')) {
            $query->where($db->quoteName('r.location_id') . ' = :loc')->bind(':loc', $locationId, ParameterType::INTEGER);
        }

        $now = ZkusebnyHelper::nowSql();

        if ($this->getState('filter.period') === 'upcoming') {
            $query->where($db->quoteName('a.real_end') . ' > :now')->bind(':now', $now);
        } elseif ($this->getState('filter.period') === 'past') {
            $query->where($db->quoteName('a.real_end') . ' <= :now')->bind(':now', $now);
        }

        if ($search = trim((string) $this->getState('filter.search'))) {
            if (str_starts_with($search, 'id:')) {
                $id = (int) substr($search, 3);
                $query->where($db->quoteName('a.id') . ' = :sid')->bind(':sid', $id, ParameterType::INTEGER);
            } else {
                $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $search) . '%';
                $query->where('(' . $db->quoteName('u.name') . ' LIKE :s1 OR ' . $db->quoteName('u.email') . ' LIKE :s2 OR '
                    . $db->quoteName('a.notes') . ' LIKE :s3)')
                    ->bind(':s1', $like)
                    ->bind(':s2', $like)
                    ->bind(':s3', $like);
            }
        }

        $ordering  = $this->getState('list.ordering', 'a.slot_start');
        $direction = strtoupper($this->getState('list.direction', 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
        $ordering  = \in_array($ordering, ['a.slot_start', 'a.id'], true) ? $ordering : 'a.slot_start';

        return $query->order($db->quoteName($ordering) . ' ' . $direction);
    }
}
