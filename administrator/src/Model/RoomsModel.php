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

class RoomsModel extends ListModel
{
    public function __construct($config = [], ?MVCFactoryInterface $factory = null)
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = ['id', 'a.id', 'title', 'a.title', 'location_title', 'a.ordering', 'published', 'location_id', 'search'];
        }

        parent::__construct($config, $factory);
    }

    protected function populateState($ordering = 'location_title', $direction = 'ASC')
    {
        parent::populateState($ordering, $direction);
    }

    protected function getStoreId($id = '')
    {
        foreach (['search', 'published', 'location_id'] as $f) {
            $id .= ':' . $this->getState('filter.' . $f);
        }

        return parent::getStoreId($id);
    }

    protected function getListQuery(): QueryInterface
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select([
                'a.*',
                $db->quoteName('l.title', 'location_title'),
                $db->quoteName('l.street'),
                $db->quoteName('l.city'),
                $db->quoteName('l.zip'),
                $db->quoteName('l.published', 'location_published'),
            ])
            ->from($db->quoteName('#__zkusebny_rooms', 'a'))
            ->join('LEFT', $db->quoteName('#__zkusebny_locations', 'l'), $db->quoteName('l.id') . ' = ' . $db->quoteName('a.location_id'));

        if (is_numeric($published = $this->getState('filter.published'))) {
            $published = (int) $published;
            $query->where($db->quoteName('a.published') . ' = :pub')->bind(':pub', $published, ParameterType::INTEGER);
        }

        if ($locationId = (int) $this->getState('filter.location_id')) {
            $query->where($db->quoteName('a.location_id') . ' = :loc')->bind(':loc', $locationId, ParameterType::INTEGER);
        }

        if ($search = trim((string) $this->getState('filter.search'))) {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $search) . '%';
            $query->where('(' . $db->quoteName('a.title') . ' LIKE :s1 OR ' . $db->quoteName('l.title') . ' LIKE :s2)')
                ->bind(':s1', $like)->bind(':s2', $like);
        }

        $map = [
            'a.id'           => ['a.id'],
            'a.title'        => ['a.title'],
            'a.ordering'     => ['a.ordering'],
            'location_title' => ['l.ordering', 'l.title', 'a.ordering', 'a.title'],
        ];
        $ordering  = $map[$this->getState('list.ordering', 'location_title')] ?? $map['location_title'];
        $direction = strtoupper($this->getState('list.direction', 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

        foreach ($ordering as $col) {
            $query->order($db->quoteName($col) . ' ' . $direction);
        }

        return $query;
    }
}
