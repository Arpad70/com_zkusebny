<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

defined('_JEXEC') or die;

use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\MVCComponent;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class implements ServiceProviderInterface
{
    public function register(Container $container): void
    {
        $ns = '\\Zkusebny\\Component\\Zkusebny';

        $container->registerServiceProvider(new MVCFactory($ns));
        $container->registerServiceProvider(new ComponentDispatcherFactory($ns));

        $container->set(
            ComponentInterface::class,
            function (Container $container) {
                $comp = new MVCComponent($container->get(\Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface::class));
                $comp->setMVCFactory($container->get(\Joomla\CMS\MVC\Factory\MVCFactoryInterface::class));
                return $comp;
            }
        );
    }
};
