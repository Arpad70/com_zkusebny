<?php

/**
 * @package     com_zkusebny
 * @license     GPL-2.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;

class DisplayController extends BaseController
{
    protected $default_view = 'reservations';

    public function display($cachable = false, $urlparams = [])
    {
        $view   = $this->input->get('view', $this->default_view);
        $layout = $this->input->get('layout', 'default');
        $id     = $this->input->getInt('id');

        // Formulář smí otevřít jen ten, kdo prošel přes reservation.add / reservation.edit.
        if ($view === 'reservation' && $layout === 'edit' && !$this->checkEditId('com_zkusebny.edit.reservation', $id)) {
            if (!\count($this->app->getMessageQueue())) {
                $this->setMessage(Text::sprintf('JLIB_APPLICATION_ERROR_UNHELD_ID', $id), 'error');
            }

            $this->setRedirect(Route::_('index.php?option=com_zkusebny&view=reservations', false));

            return $this;
        }

        if ($view === 'settings' && !$this->app->getIdentity()->authorise('core.admin', 'com_zkusebny')) {
            $this->setRedirect(Route::_('index.php?option=com_zkusebny&view=reservations', false), Text::_('JERROR_ALERTNOAUTHOR'), 'error');

            return $this;
        }

        return parent::display($cachable, $urlparams);
    }
}
