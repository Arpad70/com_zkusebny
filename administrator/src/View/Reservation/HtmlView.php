<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Administrator\View\Reservation;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Zkusebny\Component\Zkusebny\Administrator\Helper\SmsHelper;

class HtmlView extends BaseHtmlView
{
    public $form;

    public $item;

    /** @var  object[]  SMS k rezervaci (historie a doručenky) */
    public $sms = [];

    public function display($tpl = null)
    {
        $model      = $this->getModel();
        $this->form = $model->getForm();
        $this->item = $model->getItem();
        $this->sms  = SmsHelper::forReservation((int) ($this->item->id ?? 0));

        if ($errors = $model->getErrors()) {
            throw new \Exception(implode("\n", array_map('strval', $errors)), 500);
        }

        $this->addToolbar();

        parent::display($tpl);
    }

    protected function addToolbar(): void
    {
        Factory::getApplication()->getInput()->set('hidemainmenu', true);

        $isNew = empty($this->item->id);

        ToolbarHelper::title(Text::_($isNew ? 'COM_ZKUSEBNY_RESERVATION_CREATE_TITLE' : 'COM_ZKUSEBNY_RESERVATION_EDIT_TITLE'), 'calendar');
        ToolbarHelper::apply('reservation.apply');
        ToolbarHelper::save('reservation.save');
        ToolbarHelper::cancel('reservation.cancel', $isNew ? 'JTOOLBAR_CANCEL' : 'JTOOLBAR_CLOSE');
    }
}
