<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Administrator\View\Room;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HtmlView extends BaseHtmlView
{
    public $form;

    public $item;

    public function display($tpl = null)
    {
        $model      = $this->getModel();
        $this->form = $model->getForm();
        $this->item = $model->getItem();

        if ($errors = $model->getErrors()) {
            throw new \Exception(implode("\n", array_map('strval', $errors)), 500);
        }

        Factory::getApplication()->getInput()->set('hidemainmenu', true);

        $isNew = empty($this->item->id);

        ToolbarHelper::title(Text::_($isNew ? 'COM_ZKUSEBNY_ROOM_CREATE_TITLE' : 'COM_ZKUSEBNY_ROOM_EDIT_TITLE'), 'room' === 'room' ? 'music' : 'location');
        ToolbarHelper::apply('room.apply');
        ToolbarHelper::save('room.save');
        ToolbarHelper::save2new('room.save2new');
        ToolbarHelper::cancel('room.cancel', $isNew ? 'JTOOLBAR_CANCEL' : 'JTOOLBAR_CLOSE');

        parent::display($tpl);
    }
}
