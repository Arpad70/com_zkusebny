<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Administrator\Field;

\defined('_JEXEC') or die;

use Joomla\CMS\Form\Field\GroupedlistField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Zkusebny\Component\Zkusebny\Administrator\Helper\RoomHelper;
use Zkusebny\Component\Zkusebny\Administrator\Helper\ZkusebnyHelper;

/**
 * Výběr zkušebny seskupený podle poboček (s adresou).
 *
 * Atribut bookable="true" nabídne jen zveřejněné zkušebny na zveřejněných pobočkách
 * (web, API); jinak všechny (administrace).
 */
class RoomField extends GroupedlistField
{
    protected $type = 'Room';

    protected function getGroups()
    {
        $groups = parent::getGroups();

        if ((string) $this->element['bookable'] === 'true') {
            $rooms = RoomHelper::bookable();
        } else {
            $db    = ZkusebnyHelper::db();
            $query = $db->getQuery(true)
                ->select(['r.id', 'r.title', 'r.published', 'l.title AS location_title', 'l.street', 'l.city', 'l.zip'])
                ->from($db->quoteName('#__zkusebny_rooms', 'r'))
                ->join('INNER', $db->quoteName('#__zkusebny_locations', 'l'), 'l.id = r.location_id')
                ->order(['l.ordering', 'l.title', 'r.ordering', 'r.title']);
            $rooms = $db->setQuery($query)->loadObjectList() ?: [];
        }

        foreach ($rooms as $room) {
            $address = RoomHelper::address($room);
            $group   = $room->location_title . ($address !== '' ? ' – ' . $address : '');
            $text    = $room->title . ((int) ($room->published ?? 1) === 1 ? '' : ' (' . Text::_('JUNPUBLISHED') . ')');

            $groups[$group][] = HTMLHelper::_('select.option', (string) $room->id, $text);
        }

        return $groups;
    }
}
