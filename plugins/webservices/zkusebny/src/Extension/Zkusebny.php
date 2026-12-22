<?php

/**
 * @package     plg_webservices_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

namespace Zkusebny\Plugin\WebServices\Zkusebny\Extension;

use Joomla\CMS\Event\Application\BeforeApiRouteEvent;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;
use Joomla\Router\Route;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Routy REST API pro com_zkusebny:
 *
 *   GET    /api/index.php/v1/zkusebny/rooms              zkušebny k rezervaci (s pobočkou a cenou)
 *   GET    /api/index.php/v1/zkusebny/reservations       seznam mých rezervací
 *   GET    /api/index.php/v1/zkusebny/reservations/:id   detail
 *   POST   /api/index.php/v1/zkusebny/reservations       nová rezervace {room_id, slot_start, paid_hours, notes}
 *   DELETE /api/index.php/v1/zkusebny/reservations/:id   zrušení (jen před začátkem)
 *
 * Uvedené routy vyžadují přihlášení (API token uživatele).
 *
 *   POST   /api/index.php/v1/zkusebny/access/verify      ověření QR kódu čtečkou;
 *          bez uživatele, autorizace hlavičkou X-Reader-Key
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
        $router = $event->getRouter();

        $router->addRoute(new Route(
            ['POST'],
            'v1/zkusebny/access/verify',
            'access.verify',
            [],
            ['public' => true, 'component' => 'com_zkusebny']
        ));

        $router->addRoute(new Route(
            ['GET'],
            'v1/zkusebny/rooms',
            'rooms.displayList',
            [],
            ['public' => false, 'component' => 'com_zkusebny']
        ));

        $router->createCRUDRoutes(
            'v1/zkusebny/reservations',
            'reservation',
            ['component' => 'com_zkusebny']
        );
    }
}
