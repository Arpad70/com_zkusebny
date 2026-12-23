<?php

/**
 * Připomínka 30 minut před začátkem rezervace.
 * Doporučené spouštění každých 5 minut nebo častěji.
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
$remind = H::nowSql('+30 minutes');
$active = H::STATE_ACTIVE;

$query = $db->getQuery(true)
    ->select('*')
    ->from($db->quoteName('#__zkusebny_reservations'))
    ->where($db->quoteName('state') . ' = :state')
    ->where($db->quoteName('payment_status') . ' = 1')
    ->where($db->quoteName('reminded') . ' = 0')
    ->where($db->quoteName('slot_start') . ' > :now')
    ->where($db->quoteName('slot_start') . ' <= :remind')
    ->bind(':state', $active, ParameterType::INTEGER)
    ->bind(':now', $now)
    ->bind(':remind', $remind);

foreach ($db->setQuery($query)->loadObjectList() as $r) {
    $id    = (int) $r->id;
    $claim = $db->getQuery(true)
        ->update($db->quoteName('#__zkusebny_reservations'))
        ->set($db->quoteName('updated_at') . ' = UTC_TIMESTAMP()')
        ->set($db->quoteName('reminded') . ' = 1')
        ->where($db->quoteName('id') . ' = :id')
        ->where($db->quoteName('reminded') . ' = 0')
        ->bind(':id', $id, ParameterType::INTEGER);
    $db->setQuery($claim)->execute();

    if ($db->getAffectedRows() !== 1) {
        continue;
    }

    $user  = H::user((int) $r->user_id);
    $start = H::formatDate($r->slot_start, $user);
    $room  = RoomHelper::get((int) $r->room_id);
    $title = $room ? $room->title : '?';

    H::sendUserMail(
        $user,
        Text::_('COM_ZKUSEBNY_EMAIL_REMIND_SUBJECT'),
        sprintf(Text::_('COM_ZKUSEBNY_EMAIL_REMIND_BODY'), $user->name, RoomHelper::label($room), $start)
    );
    H::sendPush((int) $user->id, Text::sprintf('COM_ZKUSEBNY_PUSH_REMIND', $title), Text::_('COM_ZKUSEBNY_EMAIL_REMIND_SUBJECT'));
    H::sendUserSms($user, Text::sprintf('COM_ZKUSEBNY_SMS_REMIND', $title, $start), 'zk-remind-' . $id, (int) $id);
}
