<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Administrator\View\Rooms;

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

        ToolbarHelper::title(Text::_('COM_ZKUSEBNY_ROOMS_TITLE'), 'room' === 'room' ? 'music' : 'location');
        ToolbarHelper::addNew('room.add');
        ToolbarHelper::editList('room.edit');
        ToolbarHelper::publish('rooms.publish', 'JTOOLBAR_PUBLISH', true);
        ToolbarHelper::unpublish('rooms.unpublish', 'JTOOLBAR_UNPUBLISH', true);
        ToolbarHelper::deleteList('JGLOBAL_CONFIRM_DELETE', 'rooms.delete');

        parent::display($tpl);
    }
}
