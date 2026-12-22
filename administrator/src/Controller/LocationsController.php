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

/** Hromadné akce: zveřejnit / skrýt / smazat. Oprávnění hlídá LocationModel. */
class LocationsController extends AdminController
{
    protected $text_prefix = 'COM_ZKUSEBNY_LOCATIONS';

    public function getModel($name = 'Location', $prefix = 'Administrator', $config = ['ignore_request' => true])
    {
        return parent::getModel($name, $prefix, $config);
    }
}
