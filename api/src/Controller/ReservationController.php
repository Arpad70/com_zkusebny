<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Api\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\Date\Date;
use Joomla\CMS\MVC\Controller\ApiController;
use Joomla\Database\ParameterType;
use Zkusebny\Component\Zkusebny\Administrator\Helper\ComgateHelper;
use Zkusebny\Component\Zkusebny\Administrator\Helper\RoomHelper;
use Zkusebny\Component\Zkusebny\Administrator\Helper\ZkusebnyHelper;

/**
 * REST API rezervací přihlášeného uživatele.
 *
 * Metody odpovídají standardním CRUD routám Joomly (GET → displayList/displayItem,
 * POST → add, DELETE → delete). Routy musí zaregistrovat webservices plugin.
 *
 * POST tělo: {"room_id": 1, "slot_start": "2027-03-01T18:00", "paid_hours": 2, "notes": "…"}
 * room_id lze vynechat, pokud je k rezervaci jen jedna zkušebna (seznam: GET v1/zkusebny/rooms).
 * slot_start se přijímá v ISO 8601; bez časové zóny se bere v zóně uživatele.
 * Odpovědi vrací časy v UTC.
 */
class ReservationController extends ApiController
{
    protected $contentType = 'reservations';

    protected $default_view = 'reservations';

    public function add()
    {
        $user = $this->requireUser();
        $data = $this->input->json->getArray();

        if (empty($data['slot_start']) || !isset($data['paid_hours'])) {
            $this->sendResponse(['success' => false, 'error' => 'Missing required fields'], 400);
        }

        $hours = filter_var($data['paid_hours'], FILTER_VALIDATE_INT);

        if ($hours === false || $hours < 1 || $hours > 8) {
            $this->sendResponse(['success' => false, 'error' => 'paid_hours must be an integer between 1 and 8'], 400);
        }

        try {
            $tz    = $user->getParam('timezone', ZkusebnyHelper::siteTimezone()) ?: 'UTC';
            $start = new Date((string) $data['slot_start'], $tz);
        } catch (\Exception $e) {
            $this->sendResponse(['success' => false, 'error' => 'Invalid slot_start'], 400);
        }

        $roomId = filter_var($data['room_id'] ?? null, FILTER_VALIDATE_INT) ?: 0;

        if (!$roomId) {
            $rooms = RoomHelper::bookable();

            if (\count($rooms) !== 1) {
                $this->sendResponse(['success' => false, 'error' => 'room_id is required (see GET v1/zkusebny/rooms)'], 400);
            }

            $roomId = (int) $rooms[0]->id;
        }

        /** @var \Zkusebny\Component\Zkusebny\Site\Model\ReservationModel $model */
        $model = $this->getModel('Reservation', 'Site', ['ignore_request' => true]);

        // Jen whitelistovaná pole; id, user_id, stav a časy nastaví model a tabulka.
        $ok = $model->save([
            'room_id'    => $roomId,
            'slot_start' => $start->toSql(),
            'paid_hours' => $hours,
            'notes'      => isset($data['notes']) ? (string) $data['notes'] : null,
        ]);

        if (!$ok) {
            $this->sendResponse(['success' => false, 'error' => $model->getError()], 400);
        }

        $id          = (int) $model->getState($model->getName() . '.id');
        $reservation = $this->loadOwn($id, (int) $user->id);

        $paymentUrl = null;
        $warning    = null;

        if ($reservation) {
            ZkusebnyHelper::reservationCreated($reservation);

            try {
                $paymentUrl = ComgateHelper::startPayment($reservation, $user);
            } catch (\RuntimeException $e) {
                $warning = 'Payment could not be started, use payment_url later from the website.';
            }

            $reservation = $this->loadOwn($id, (int) $user->id);
            unset($reservation->access_code, $reservation->payment_redirect);
        }

        // payment_url: kam poslat zákazníka zaplatit; null = zaplaceno (QR kód odešel e-mailem).
        $this->sendResponse(['success' => true, 'id' => $id, 'payment_url' => $paymentUrl, 'warning' => $warning, 'data' => $reservation], 201);
    }

    public function edit()
    {
        $this->sendResponse(['success' => false, 'error' => 'Editing reservations is not supported'], 405);
    }

    public function displayItem($id = null)
    {
        $user = $this->requireUser();
        $id   = (int) ($id ?? $this->input->getInt('id'));

        if (!$id) {
            $this->sendResponse(['success' => false, 'error' => 'Missing reservation ID'], 400);
        }

        $reservation = $this->loadOwn($id, (int) $user->id);

        if (!$reservation) {
            $this->sendResponse(['success' => false, 'error' => 'Reservation not found'], 404);
        }

        unset($reservation->access_code, $reservation->payment_redirect);

        $this->sendResponse(['success' => true, 'data' => $reservation]);
    }

    public function displayList()
    {
        $user   = $this->requireUser();
        $userId = (int) $user->id;
        $db     = ZkusebnyHelper::db();

        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__zkusebny_reservations'))
            ->where($db->quoteName('user_id') . ' = :uid')
            ->bind(':uid', $userId, ParameterType::INTEGER)
            ->order($db->quoteName('slot_start') . ' DESC');

        $items = $db->setQuery($query)->loadObjectList();

        foreach ($items as $item) {
            unset($item->access_code, $item->payment_redirect);
        }

        $this->sendResponse(['success' => true, 'data' => $items]);
    }

    public function delete($id = null)
    {
        $user = $this->requireUser();
        $id   = (int) ($id ?? $this->input->getInt('id'));

        if (!$id) {
            $this->sendResponse(['success' => false, 'error' => 'Missing reservation ID'], 400);
        }

        /** @var \Zkusebny\Component\Zkusebny\Administrator\Model\ReservationModel $model */
        $model       = $this->getModel('Reservation', 'Administrator', ['ignore_request' => true]);
        $reservation = $model->cancel($id, (int) $user->id);

        if (!$reservation) {
            $this->sendResponse(['success' => false, 'error' => $model->getError()], 409);
        }

        ZkusebnyHelper::reservationCancelled($reservation);

        $this->sendResponse(['success' => true]);
    }

    private function requireUser(): \Joomla\CMS\User\User
    {
        $user = $this->app->getIdentity();

        if (!$user || !$user->id) {
            $this->sendResponse(['success' => false, 'error' => 'Unauthorized'], 401);
        }

        return $user;
    }

    private function loadOwn(int $id, int $userId): ?object
    {
        $db    = ZkusebnyHelper::db();
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__zkusebny_reservations'))
            ->where($db->quoteName('id') . ' = :id')
            ->where($db->quoteName('user_id') . ' = :uid')
            ->bind(':id', $id, ParameterType::INTEGER)
            ->bind(':uid', $userId, ParameterType::INTEGER);

        return $db->setQuery($query)->loadObject() ?: null;
    }

    /** Odešle JSON a ukončí požadavek. */
    private function sendResponse(array $data, int $code = 200): never
    {
        $this->app->setHeader('status', $code, true);
        $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $this->app->sendHeaders();
        echo json_encode($data);
        $this->app->close();

        exit;
    }
}
