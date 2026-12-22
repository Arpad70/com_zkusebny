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

class SettingsController extends BaseController
{
    public function save()
    {
        $this->checkToken();

        $back = Route::_('index.php?option=com_zkusebny&view=settings', false);

        if (!$this->app->getIdentity()->authorise('core.admin', 'com_zkusebny')) {
            $this->setRedirect(Route::_('index.php?option=com_zkusebny&view=reservations', false), Text::_('JERROR_ALERTNOAUTHOR'), 'error');

            return false;
        }

        /** @var \Zkusebny\Component\Zkusebny\Administrator\Model\SettingsModel $model */
        $model = $this->getModel('Settings', 'Administrator');
        $data  = $this->input->post->get('jform', [], 'array');
        $form  = $model->getForm($data, false);
        $valid = $form ? $model->validate($form, $data) : false;

        if ($valid === false) {
            foreach (\array_slice($model->getErrors(), 0, 3) as $error) {
                $this->app->enqueueMessage($error instanceof \Exception ? $error->getMessage() : $error, 'error');
            }

            $this->app->setUserState('com_zkusebny.settings.data', $data);
            $this->setRedirect($back);

            return false;
        }

        if (!$model->save($valid)) {
            $this->setRedirect($back, $model->getError(), 'error');

            return false;
        }

        $this->app->setUserState('com_zkusebny.settings.data', null);

        $target = $this->getTask() === 'apply' ? $back : Route::_('index.php?option=com_zkusebny&view=reservations', false);
        $this->setRedirect($target, Text::_('COM_ZKUSEBNY_SETTINGS_SAVED'));

        return true;
    }

    public function cancel()
    {
        $this->app->setUserState('com_zkusebny.settings.data', null);
        $this->setRedirect(Route::_('index.php?option=com_zkusebny&view=reservations', false));

        return true;
    }

    public function __construct($config = [], $factory = null, $app = null, $input = null)
    {
        parent::__construct($config, $factory, $app, $input);
        $this->registerTask('apply', 'save');
    }
}
