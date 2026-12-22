<?php

/**
 * @package     com_zkusebny
 * @license     GPL-2.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Administrator\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\QueryInterface;

class ReservationsModel extends ListModel
{
    public function __construct($config = [], ?\Joomla\CMS\MVC\Factory\MVCFactoryInterface $factory = null)
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = [
                'id', 'a.id',
                'slot_start', 'a.slot_start',
                'state', 'a.state',
                'user_id', 'a.user_id',
            ];
        }

        parent::__construct($config, $factory);
    }

    protected function getListQuery(): QueryInterface
    {
        $db = $this->getDatabase();

        return $db->getQuery(true)
            ->select(['a.*', $db->quoteName('u.name', 'user_name')])
            ->from($db->quoteName('#__zkusebny_reservations', 'a'))
            ->join('LEFT', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = ' . $db->quoteName('a.user_id'))
            ->order($db->quoteName('a.slot_start') . ' DESC');
    }
}
