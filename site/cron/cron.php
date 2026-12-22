<?php

/**
 * Ukončení rezervací: po real_end vypne relé Shelly a nechá ho běžet
 * po balicí čas. Doporučené spouštění každou minutu.
 *
 * Pokud zařízení neodpoví, rezervace zůstane aktivní a zkusí se to při dalším běhu.
 *
 * @package     com_zkusebny
 * @license     GPL-2.0-or-later
 */

require __DIR__ . '/bootstrap.php';

use Joomla\Database\ParameterType;
use Zkusebny\Component\Zkusebny\Administrator\Helper\ShellyHelper;
use Zkusebny\Component\Zkusebny\Administrator\Helper\ZkusebnyHelper as H;

$db       = H::db();
$now      = H::nowSql();
$active   = H::STATE_ACTIVE;
$finished = H::STATE_FINISHED;

$query = $db->getQuery(true)
    ->select($db->quoteName('id'))
    ->from($db->quoteName('#__zkusebny_reservations'))
    ->where($db->quoteName('state') . ' = :state')
    ->where($db->quoteName('real_end') . ' <= :now')
    ->bind(':state', $active, ParameterType::INTEGER)
    ->bind(':now', $now);

$ids = array_map('intval', $db->setQuery($query)->loadColumn());

if (!$ids) {
    exit(0);
}

// Jedno přepnutí relé stačí i pro víc rezervací končících zároveň.
if (!ShellyHelper::endSession()) {
    fwrite(STDERR, "Shelly neodpovídá, rezervace " . implode(',', $ids) . " zůstávají aktivní.\n");
    exit(1);
}

$update = $db->getQuery(true)
    ->update($db->quoteName('#__zkusebny_reservations'))
    ->set($db->quoteName('state') . ' = :finished')
    ->whereIn($db->quoteName('id'), $ids)
    ->where($db->quoteName('state') . ' = :state')
    ->bind(':finished', $finished, ParameterType::INTEGER)
    ->bind(':state', $active, ParameterType::INTEGER);

$db->setQuery($update)->execute();
