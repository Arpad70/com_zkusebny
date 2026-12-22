<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Administrator\View\Locations;

\defined('_JEXEC') or die;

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
        $model               = $this->getModel();
        $this->items         = $model->getItems();
        $this->pagination    = $model->getPagination();
        $this->state         = $model->getState();
        $this->filterForm    = $model->getFilterForm();
        $this->activeFilters = $model->getActiveFilters();

        ToolbarHelper::title(Text::_('COM_ZKUSEBNY_LOCATIONS_TITLE'), 'location' === 'room' ? 'music' : 'location');
        ToolbarHelper::addNew('location.add');
        ToolbarHelper::editList('location.edit');
        ToolbarHelper::publish('locations.publish', 'JTOOLBAR_PUBLISH', true);
        ToolbarHelper::unpublish('locations.unpublish', 'JTOOLBAR_UNPUBLISH', true);
        ToolbarHelper::deleteList('JGLOBAL_CONFIRM_DELETE', 'locations.delete');

        parent::display($tpl);
    }
}
