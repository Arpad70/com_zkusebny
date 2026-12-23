<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Site\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Session\Session;
use Joomla\Database\ParameterType;

class PushController extends BaseController
{
    public function register()
    {
        if (!Session::checkToken('post')) {
            $this->sendJson(['success' => false, 'error' => 'Neplatný token'], 403);

            return;
        }

        $userId   = (int) $this->app->getIdentity()->id;
        $playerId = substr($this->input->post->getString('player_id', ''), 0, 64);

        if (!$userId || $playerId === '') {
            $this->sendJson(['success' => false, 'error' => 'Chybí data'], 400);

            return;
        }

        $db    = $this->getDatabase();
        $query = 'REPLACE INTO ' . $db->quoteName('#__zkusebny_push')
            . ' (' . $db->quoteName('user_id') . ', ' . $db->quoteName('player_id')
            . ', ' . $db->quoteName('created_at') . ', ' . $db->quoteName('updated_at') . ')'
            . ' VALUES (:uid, :pid, UTC_TIMESTAMP(), UTC_TIMESTAMP())';
        $stmt  = $db->getQuery(true)->setQuery($query)
            ->bind(':uid', $userId, ParameterType::INTEGER)
            ->bind(':pid', $playerId);
        $db->setQuery($stmt)->execute();

        $this->sendJson(['success' => true]);
    }

    private function getDatabase(): \Joomla\Database\DatabaseInterface
    {
        return \Joomla\CMS\Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
    }

    private function sendJson(array $data, int $status = 200): void
    {
        $this->app->setHeader('status', $status, true);
        $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $this->app->sendHeaders();
        echo json_encode($data);
        $this->app->close();
    }
}
