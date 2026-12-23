<?php

/**
 * 1) Zruší nezaplacené rezervace po uplynutí lhůty na zaplacení (uvolní termín).
 * 2) Ukončení rezervací: po real_end vypne relé Shelly dané zkušebny a nechá ho běžet
 * po balicí čas. Doporučené spouštění každou minutu.
 *
 * Pokud zařízení neodpoví, rezervace zůstane aktivní a zkusí se to při dalším běhu.
 *
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

require __DIR__ . '/bootstrap.php';

use Joomla\Database\ParameterType;
use Zkusebny\Component\Zkusebny\Administrator\Helper\AccessHelper;
use Zkusebny\Component\Zkusebny\Administrator\Helper\ComgateHelper;
use Zkusebny\Component\Zkusebny\Administrator\Helper\RoomHelper;
use Zkusebny\Component\Zkusebny\Administrator\Helper\ShellyHelper;
use Zkusebny\Component\Zkusebny\Administrator\Helper\ZkusebnyHelper as H;

$db       = H::db();
$now      = H::nowSql();
$active   = H::STATE_ACTIVE;
$finished = H::STATE_FINISHED;

// 1) Nezaplacené po lhůtě (5 minut rezerva na doběhnutí platby v bráně).
$deadline = H::nowSql('-5 minutes');
$query    = $db->getQuery(true)
    ->select('*')
    ->from($db->quoteName('#__zkusebny_reservations'))
    ->where($db->quoteName('state') . ' = :state')
    ->where($db->quoteName('payment_status') . ' = 0')
    ->where($db->quoteName('payment_deadline') . ' IS NOT NULL')
    ->where($db->quoteName('payment_deadline') . ' < :deadline')
    ->bind(':state', $active, ParameterType::INTEGER)
    ->bind(':deadline', $deadline);

foreach ($db->setQuery($query)->loadObjectList() as $r) {
    // Poslední kontrola u brány – platba mohla projít, jen nedorazila notifikace.
    if (!empty($r->payment_trans_id) && ComgateHelper::isConfigured()) {
        try {
            $status = ComgateHelper::getStatus($r->payment_trans_id)['status'];

            if ($status === 'PAID') {
                AccessHelper::markPaid((int) $r->id, $r->payment_trans_id);
                continue;
            }

            if ($status === 'PENDING' || $status === 'AUTHORIZED') {
                continue;
            }
        } catch (\RuntimeException $e) {
            continue; // brána nedostupná – zkusíme příště
        }
    }

    $id        = (int) $r->id;
    $cancelled = H::STATE_CANCELLED;
    $reason    = 'Nezaplaceno včas';
    $update    = $db->getQuery(true)
        ->update($db->quoteName('#__zkusebny_reservations'))
        ->set($db->quoteName('updated_at') . ' = UTC_TIMESTAMP()')
        ->set($db->quoteName('state') . ' = :cancelled')
        ->set($db->quoteName('canceled_at') . ' = :now')
        ->set($db->quoteName('cancellation_reason') . ' = :reason')
        ->where($db->quoteName('id') . ' = :id')
        ->where($db->quoteName('state') . ' = :state')
        ->where($db->quoteName('payment_status') . ' = 0')
        ->bind(':cancelled', $cancelled, ParameterType::INTEGER)
        ->bind(':now', $now)
        ->bind(':reason', $reason)
        ->bind(':id', $id, ParameterType::INTEGER)
        ->bind(':state', $active, ParameterType::INTEGER);
    $db->setQuery($update)->execute();

    if ($db->getAffectedRows() === 1) {
        $user = H::user((int) $r->user_id);
        H::sendUserMail(
            $user,
            \Joomla\CMS\Language\Text::_('COM_ZKUSEBNY_EMAIL_EXPIRED_SUBJECT'),
            sprintf(\Joomla\CMS\Language\Text::_('COM_ZKUSEBNY_EMAIL_EXPIRED_BODY'), $user->name, RoomHelper::label(RoomHelper::get((int) $r->room_id)), H::formatDate($r->slot_start, $user))
        );
    }
}

// 2) Konec rezervací – zamčení, zvlášť pro každou zkušebnu (každá má vlastní relé).
$query = $db->getQuery(true)
    ->select([$db->quoteName('id'), $db->quoteName('room_id')])
    ->from($db->quoteName('#__zkusebny_reservations'))
    ->where($db->quoteName('state') . ' = :state')
    ->where($db->quoteName('real_end') . ' <= :now')
    ->bind(':state', $active, ParameterType::INTEGER)
    ->bind(':now', $now);

$byRoom = [];

foreach ($db->setQuery($query)->loadObjectList() as $row) {
    $byRoom[(int) $row->room_id][] = (int) $row->id;
}

$failed = false;

foreach ($byRoom as $roomId => $ids) {
    // Jedno přepnutí relé stačí i pro víc rezervací téže zkušebny končících zároveň.
    if (!ShellyHelper::endSession(RoomHelper::get($roomId))) {
        fwrite(STDERR, "Shelly zkušebny #$roomId neodpovídá, rezervace " . implode(',', $ids) . " zůstávají aktivní.\n");
        $failed = true;
        continue;
    }

    $update = $db->getQuery(true)
        ->update($db->quoteName('#__zkusebny_reservations'))
        ->set($db->quoteName('updated_at') . ' = UTC_TIMESTAMP()')
        ->set($db->quoteName('state') . ' = :finished')
        ->whereIn($db->quoteName('id'), $ids)
        ->where($db->quoteName('state') . ' = :state')
        ->bind(':finished', $finished, ParameterType::INTEGER)
        ->bind(':state', $active, ParameterType::INTEGER);

    $db->setQuery($update)->execute();
}

exit($failed ? 1 : 0);
