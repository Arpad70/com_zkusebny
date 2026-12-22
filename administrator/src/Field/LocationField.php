<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Administrator\Field;

\defined('_JEXEC') or die;

use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use Zkusebny\Component\Zkusebny\Administrator\Helper\RoomHelper;
use Zkusebny\Component\Zkusebny\Administrator\Helper\ZkusebnyHelper;

/** Výběr pobočky. */
class LocationField extends ListField
{
    protected $type = 'Location';

    protected function getOptions()
    {
        $db    = ZkusebnyHelper::db();
        $query = $db->getQuery(true)
            ->select(['id', 'title', 'street', 'city', 'zip'])
            ->from($db->quoteName('#__zkusebny_locations'))
            ->order(['ordering', 'title']);

        $options = parent::getOptions();

        foreach ($db->setQuery($query)->loadObjectList() as $loc) {
            $address   = RoomHelper::address($loc);
            $options[] = HTMLHelper::_('select.option', (string) $loc->id, $loc->title . ($address !== '' ? ' – ' . $address : ''));
        }

        return $options;
    }
}
