<?php

/**
 * Notifikace o začátku rezervace a 10 minut před jejím koncem.
 * Doporučené spouštění každou minutu; opakované nebo zpožděné běhy neposílají duplicity.
 *
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

require __DIR__ . '/bootstrap.php';

use Joomla\CMS\Language\Text;
use Joomla\Database\ParameterType;
use Zkusebny\Component\Zkusebny\Administrator\Helper\RoomHelper;
use Zkusebny\Component\Zkusebny\Administrator\Helper\ZkusebnyHelper as H;

$db     = H::db();
$now    = H::nowSql();
$active = H::STATE_ACTIVE;

/**
 * Atomicky nastaví příznak; vrací true jen tomu běhu, který ho nastavil jako první.
 */
$claim = static function (int $id, string $flag) use ($db): bool {
    $query = $db->getQuery(true)
        ->update($db->quoteName('#__zkusebny_reservations'))
        ->set($db->quoteName('updated_at') . ' = UTC_TIMESTAMP()')
        ->set($db->quoteName($flag) . ' = 1')
        ->where($db->quoteName('id') . ' = :id')
        ->where($db->quoteName($flag) . ' = 0')
        ->bind(':id', $id, ParameterType::INTEGER);

    $db->setQuery($query)->execute();

    return $db->getAffectedRows() === 1;
};

// Rezervace, které začaly a ještě neskončily.
$query = $db->getQuery(true)
    ->select('*')
    ->from($db->quoteName('#__zkusebny_reservations'))
    ->where($db->quoteName('state') . ' = :state')
    ->where($db->quoteName('payment_status') . ' = 1')
    ->where($db->quoteName('start_notified') . ' = 0')
    ->where($db->quoteName('unlock_time') . ' <= :now')
    ->where($db->quoteName('real_end') . ' > :now2')
    ->bind(':state', $active, ParameterType::INTEGER)
    ->bind(':now', $now)
    ->bind(':now2', $now);

foreach ($db->setQuery($query)->loadObjectList() as $r) {
    if ($claim((int) $r->id, 'start_notified')) {
        H::notifyUser(H::user((int) $r->user_id), Text::_('COM_ZKUSEBNY_NOTIFY_START_SUBJECT'), Text::sprintf('COM_ZKUSEBNY_NOTIFY_START_BODY', RoomHelper::label(RoomHelper::get((int) $r->room_id))), 'zk-start-' . (int) $r->id, (int) $r->id);
    }
}

// Rezervace, které končí do 10 minut.
$limit = H::nowSql('+10 minutes');
$query = $db->getQuery(true)
    ->select('*')
    ->from($db->quoteName('#__zkusebny_reservations'))
    ->where($db->quoteName('state') . ' = :state')
    ->where($db->quoteName('payment_status') . ' = 1')
    ->where($db->quoteName('notified') . ' = 0')
    ->where($db->quoteName('real_end') . ' > :now')
    ->where($db->quoteName('real_end') . ' <= :limit')
    ->bind(':state', $active, ParameterType::INTEGER)
    ->bind(':now', $now)
    ->bind(':limit', $limit);

foreach ($db->setQuery($query)->loadObjectList() as $r) {
    if ($claim((int) $r->id, 'notified')) {
        H::notifyUser(H::user((int) $r->user_id), Text::_('COM_ZKUSEBNY_NOTIFY_END_SUBJECT'), Text::sprintf('COM_ZKUSEBNY_NOTIFY_END_BODY', RoomHelper::get((int) $r->room_id)->title ?? '?'), 'zk-end-' . (int) $r->id, (int) $r->id);
    }
}
