<?php

/**
 * Společný start cron skriptů com_zkusebny.
 *
 * Skripty se instalují do components/com_zkusebny/cron, kořen Joomly je tedy
 * o tři úrovně výš. Jinou cestu lze zadat proměnnou prostředí JOOMLA_ROOT.
 *
 * Spouštět jen z příkazové řádky, např.:
 *   * * * * * php /cesta/k/joomle/components/com_zkusebny/cron/cron.php
 *
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

const _JEXEC = 1;

define('JPATH_BASE', rtrim(getenv('JOOMLA_ROOT') ?: dirname(__DIR__, 3), '/'));

if (!is_file(JPATH_BASE . '/includes/defines.php')) {
    fwrite(STDERR, 'Joomla nenalezena v ' . JPATH_BASE . " (nastavte JOOMLA_ROOT)\n");
    exit(1);
}

require_once JPATH_BASE . '/includes/defines.php';
require_once JPATH_BASE . '/includes/framework.php';

// Bez webové aplikace je potřeba zaregistrovat jmenné prostory rozšíření ručně.
\JLoader::register('JNamespacePsr4Map', JPATH_LIBRARIES . '/namespacemap.php');
(new \JNamespacePsr4Map())->load();

\Joomla\CMS\Factory::getLanguage()->load('com_zkusebny', JPATH_SITE);
