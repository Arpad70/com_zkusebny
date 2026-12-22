<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\AdminController;

/** Hromadné akce: zveřejnit / skrýt / smazat. Oprávnění hlídá RoomModel. */
class RoomsController extends AdminController
{
    protected $text_prefix = 'COM_ZKUSEBNY_ROOMS';

    public function getModel($name = 'Room', $prefix = 'Administrator', $config = ['ignore_request' => true])
    {
        return parent::getModel($name, $prefix, $config);
    }
}
