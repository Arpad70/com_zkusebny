<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Site\View\Reservation;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Zkusebny\Component\Zkusebny\Administrator\Helper\ZkusebnyHelper;

class HtmlView extends BaseHtmlView
{
    public $form;

    public string $oneSignalAppId = '';

    public function display($tpl = null)
    {
        $app = Factory::getApplication();

        if ($app->getIdentity()->guest) {
            $return = base64_encode(Uri::getInstance()->toString());
            $app->enqueueMessage(Text::_('COM_ZKUSEBNY_NOT_LOGGED_IN'), 'warning');
            $app->redirect(Route::_('index.php?option=com_users&view=login&return=' . $return, false));

            return;
        }

        $this->form = $this->getModel()->getForm();

        if (ZkusebnyHelper::config('push_enabled') === '1') {
            $this->oneSignalAppId = ZkusebnyHelper::config('onesignal_app_id');
        }

        parent::display($tpl);
    }
}
