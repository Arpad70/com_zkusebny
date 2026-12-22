<?php

/**
 * Instalační skript balíčku: po instalaci zapne webservices plugin.
 *
 * @package     pkg_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

class Pkg_ZkusebnyInstallerScript
{
    public function postflight(string $type, $parent): bool
    {
        if ($type !== 'install' && $type !== 'discover_install') {
            return true;
        }

        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__extensions'))
            ->set($db->quoteName('enabled') . ' = 1')
            ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
            ->where($db->quoteName('folder') . ' = ' . $db->quote('webservices'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('zkusebny'));

        $db->setQuery($query)->execute();

        return true;
    }
}
