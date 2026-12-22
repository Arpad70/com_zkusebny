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

class LocationsModel extends ListModel
{
    public function __construct($config = [], ?MVCFactoryInterface $factory = null)
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = ['id', 'a.id', 'title', 'a.title', 'city', 'a.city', 'ordering', 'a.ordering', 'published', 'search'];
        }

        parent::__construct($config, $factory);
    }

    protected function populateState($ordering = 'a.ordering', $direction = 'ASC')
    {
        parent::populateState($ordering, $direction);
    }

    protected function getStoreId($id = '')
    {
        return parent::getStoreId($id . ':' . $this->getState('filter.search') . ':' . $this->getState('filter.published'));
    }

    protected function getListQuery(): QueryInterface
    {
        $db    = $this->getDatabase();
        $rooms = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__zkusebny_rooms', 'r'))
            ->where($db->quoteName('r.location_id') . ' = ' . $db->quoteName('a.id'));

        $query = $db->getQuery(true)
            ->select(['a.*', '(' . $rooms . ') AS ' . $db->quoteName('room_count')])
            ->from($db->quoteName('#__zkusebny_locations', 'a'));

        if (is_numeric($published = $this->getState('filter.published'))) {
            $published = (int) $published;
            $query->where($db->quoteName('a.published') . ' = :pub')->bind(':pub', $published, ParameterType::INTEGER);
        }

        if ($search = trim((string) $this->getState('filter.search'))) {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $search) . '%';
            $query->where('(' . $db->quoteName('a.title') . ' LIKE :s1 OR ' . $db->quoteName('a.street') . ' LIKE :s2 OR '
                . $db->quoteName('a.city') . ' LIKE :s3)')
                ->bind(':s1', $like)->bind(':s2', $like)->bind(':s3', $like);
        }

        $ordering  = $this->getState('list.ordering', 'a.ordering');
        $ordering  = \in_array($ordering, ['a.id', 'a.title', 'a.city', 'a.ordering'], true) ? $ordering : 'a.ordering';
        $direction = strtoupper($this->getState('list.direction', 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

        return $query->order($db->quoteName($ordering) . ' ' . $direction)->order($db->quoteName('a.title'));
    }
}
