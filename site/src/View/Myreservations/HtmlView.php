<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Site\View\Myreservations;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

class HtmlView extends BaseHtmlView
{
    public $items = [];

    public function display($tpl = null)
    {
        $user = Factory::getApplication()->getIdentity();

        if ($user->guest) {
            throw new \Exception(Text::_('COM_ZKUSEBNY_NOT_LOGGED_IN'), 403);
        }

        $this->items = $this->getModel()->getUserReservations((int) $user->id);

        parent::display($tpl);
    }
}
