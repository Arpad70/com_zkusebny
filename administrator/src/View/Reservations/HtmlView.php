<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Administrator\View\Reservations;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HtmlView extends BaseHtmlView
{
    public $items = [];

    public $pagination;

    public $state;

    public $filterForm;

    public $activeFilters = [];

    public function display($tpl = null)
    {
        $model            = $this->getModel();
        $this->items      = $model->getItems();
        $this->pagination = $model->getPagination();
        $this->state         = $model->getState();
        $this->filterForm    = $model->getFilterForm();
        $this->activeFilters = $model->getActiveFilters();

        $this->addToolbar();

        parent::display($tpl);
    }

    protected function addToolbar(): void
    {
        $user = Factory::getApplication()->getIdentity();

        ToolbarHelper::title(Text::_('COM_ZKUSEBNY_RESERVATIONS_TITLE'), 'calendar');

        if ($user->authorise('core.create', 'com_zkusebny')) {
            ToolbarHelper::addNew('reservation.add');
        }

        if ($user->authorise('core.edit', 'com_zkusebny')) {
            ToolbarHelper::editList('reservation.edit');
        }

        if ($user->authorise('core.delete', 'com_zkusebny')) {
            ToolbarHelper::deleteList('COM_ZKUSEBNY_CONFIRM_DELETE', 'reservations.delete');
        }

        if ($user->authorise('core.admin', 'com_zkusebny')) {
            ToolbarHelper::link('index.php?option=com_zkusebny&view=rooms', 'COM_ZKUSEBNY_ROOMS_TITLE', 'music');
            ToolbarHelper::link('index.php?option=com_zkusebny&view=locations', 'COM_ZKUSEBNY_LOCATIONS_TITLE', 'location');
            ToolbarHelper::link('index.php?option=com_zkusebny&view=settings', 'COM_ZKUSEBNY_SETTINGS_TITLE', 'cog');
            ToolbarHelper::preferences('com_zkusebny');
        }
    }
}
