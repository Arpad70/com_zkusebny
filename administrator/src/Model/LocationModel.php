<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Administrator\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\AdminModel;

/** Správa je součástí konfigurace, proto všechny změny vyžadují core.admin. */
class LocationModel extends AdminModel
{
    public function getTable($name = 'Location', $prefix = 'Administrator', $options = [])
    {
        return parent::getTable($name, $prefix, $options);
    }

    public function getForm($data = [], $loadData = true)
    {
        $form = $this->loadForm('com_zkusebny.location', 'location', ['control' => 'jform', 'load_data' => $loadData]);

        return empty($form) ? false : $form;
    }

    protected function loadFormData()
    {
        $data = Factory::getApplication()->getUserState('com_zkusebny.edit.location.data', []);

        return empty($data) ? $this->getItem() : $data;
    }

    protected function canDelete($record)
    {
        return $this->getCurrentUser()->authorise('core.admin', 'com_zkusebny');
    }

    protected function canEditState($record)
    {
        return $this->getCurrentUser()->authorise('core.admin', 'com_zkusebny');
    }
}
