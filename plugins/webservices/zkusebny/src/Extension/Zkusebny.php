<?php

/**
 * @package     plg_webservices_zkusebny
 * @license     GPL-2.0-or-later
 */

namespace Zkusebny\Plugin\WebServices\Zkusebny\Extension;

use Joomla\CMS\Event\Application\BeforeApiRouteEvent;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Routy REST API pro com_zkusebny:
 *
 *   GET    /api/index.php/v1/zkusebny/reservations       seznam mých rezervací
 *   GET    /api/index.php/v1/zkusebny/reservations/:id   detail
 *   POST   /api/index.php/v1/zkusebny/reservations       nová rezervace {slot_start, paid_hours, notes}
 *   DELETE /api/index.php/v1/zkusebny/reservations/:id   zrušení (jen před začátkem)
 *
 * Všechny routy vyžadují přihlášení (API token uživatele).
 */
final class Zkusebny extends CMSPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            'onBeforeApiRoute' => 'onBeforeApiRoute',
        ];
    }

    public function onBeforeApiRoute(BeforeApiRouteEvent $event): void
    {
        $event->getRouter()->createCRUDRoutes(
            'v1/zkusebny/reservations',
            'reservation',
            ['component' => 'com_zkusebny']
        );
    }
}
