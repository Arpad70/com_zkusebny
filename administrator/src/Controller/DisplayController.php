<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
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

        // Formulář smí otevřít jen ten, kdo prošel přes <entita>.add / <entita>.edit.
        $forms = ['reservation' => 'reservations', 'location' => 'locations', 'room' => 'rooms'];

        if (isset($forms[$view]) && $layout === 'edit' && !$this->checkEditId('com_zkusebny.edit.' . $view, $id)) {
            if (!\count($this->app->getMessageQueue())) {
                $this->setMessage(Text::sprintf('JLIB_APPLICATION_ERROR_UNHELD_ID', $id), 'error');
            }

            $this->setRedirect(Route::_('index.php?option=com_zkusebny&view=' . $forms[$view], false));

            return $this;
        }

        // Nastavení, pobočky a zkušebny (vč. klíčů čteček) jsou konfigurace => core.admin.
        if (\in_array($view, ['settings', 'locations', 'location', 'rooms', 'room'], true)
            && !$this->app->getIdentity()->authorise('core.admin', 'com_zkusebny')) {
            $this->setRedirect(Route::_('index.php?option=com_zkusebny&view=reservations', false), Text::_('JERROR_ALERTNOAUTHOR'), 'error');

            return $this;
        }

        return parent::display($cachable, $urlparams);
    }
}
