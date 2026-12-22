<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Api\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\BaseController;
use Zkusebny\Component\Zkusebny\Administrator\Helper\RoomHelper;

/**
 * GET /api/index.php/v1/zkusebny/rooms – zkušebny k rezervaci včetně pobočky a ceny.
 */
class RoomsController extends BaseController
{
    public function displayList()
    {
        $user = $this->app->getIdentity();

        if (!$user || !$user->id) {
            $this->respond(['success' => false, 'error' => 'Unauthorized'], 401);
        }

        $rooms = array_map(static fn (object $r): array => [
            'id'             => (int) $r->id,
            'title'          => $r->title,
            'description'    => $r->description,
            'price_per_hour' => RoomHelper::pricePerHour($r),
            'packup_minutes' => RoomHelper::packupMinutes($r),
            'location'       => [
                'id'      => (int) $r->location_id,
                'title'   => $r->location_title,
                'address' => RoomHelper::address($r),
            ],
        ], RoomHelper::bookable());

        $this->respond(['success' => true, 'data' => $rooms]);
    }

    private function respond(array $data, int $code = 200): never
    {
        $this->app->setHeader('status', $code, true);
        $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $this->app->sendHeaders();
        echo json_encode($data);
        $this->app->close();

        exit;
    }
}
