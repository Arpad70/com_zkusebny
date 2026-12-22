<?php

/**
 * @package     plg_webservices_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Zkusebny\Plugin\WebServices\Zkusebny\Extension\Zkusebny;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(
            PluginInterface::class,
            $container->lazy(Zkusebny::class, function (Container $container) {
                $plugin = new Zkusebny((array) PluginHelper::getPlugin('webservices', 'zkusebny'));
                $plugin->setApplication(Factory::getApplication());

                return $plugin;
            })
        );
    }
};
