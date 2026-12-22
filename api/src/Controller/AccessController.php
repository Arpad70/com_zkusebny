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
use Zkusebny\Component\Zkusebny\Administrator\Helper\AccessHelper;
use Zkusebny\Component\Zkusebny\Administrator\Helper\RoomHelper;

/**
 * Ověření QR kódu čtečkou u dveří.
 *
 *   POST /api/index.php/v1/zkusebny/access/verify
 *   Hlavička: X-Reader-Key: <klíč čtečky ze zkušebny v administraci>
 *   Tělo (JSON): {"code": "ZK1:…"}
 *
 * Odpověď: {"allow": true|false, "reason": "...", "reservation_id": …, "valid_from": "…", "valid_until": "…"}
 * Časy jsou v UTC. Dveře se mají odemknout jen při "allow": true.
 * Klíč určuje zkušebnu: QR kód z rezervace jiné zkušebny se odmítne (reason "wrong_room").
 */
class AccessController extends BaseController
{
    public function verify()
    {
        if ($this->input->getMethod() !== 'POST') {
            $this->respond(['allow' => false, 'reason' => 'method_not_allowed'], 405);
        }

        $room = RoomHelper::getByReaderKey((string) $this->input->server->getString('HTTP_X_READER_KEY', ''));

        if (!$room) {
            $this->respond(['allow' => false, 'reason' => 'unauthorized'], 401);
        }

        $json = $this->input->json->getArray();
        $code = trim((string) ($json['code'] ?? $this->input->post->getString('code', '')));

        $this->respond(AccessHelper::verify($code, (int) $room->id) + ['room_id' => (int) $room->id]);
    }

    private function respond(array $data, int $code = 200): never
    {
        $this->app->setHeader('status', $code, true);
        $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $this->app->setHeader('Cache-Control', 'no-store', true);
        $this->app->sendHeaders();
        echo json_encode($data);
        $this->app->close();

        exit;
    }
}
