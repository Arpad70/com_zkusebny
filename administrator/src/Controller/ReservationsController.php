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

/**
 * Hromadné akce v seznamu rezervací (smazání). Oprávnění core.delete hlídá AdminModel.
 */
class ReservationsController extends AdminController
{
    protected $text_prefix = 'COM_ZKUSEBNY_RESERVATIONS';

    public function getModel($name = 'Reservation', $prefix = 'Administrator', $config = ['ignore_request' => true])
    {
        return parent::getModel($name, $prefix, $config);
    }
}
