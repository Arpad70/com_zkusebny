<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Zkusebny\Component\Zkusebny\Administrator\Helper\ComgateHelper;

$this->getDocument()->getWebAssetManager()->useScript('keepalive')->useScript('form.validate');
?>
<form action="<?php echo Route::_('index.php?option=com_zkusebny&layout=edit&id=' . (int) $this->item->id); ?>"
    method="post" name="adminForm" id="adminForm" class="form-validate">
    <div class="row">
        <div class="col-lg-6">
            <fieldset class="options-form">
                <legend><?php echo Text::_('COM_ZKUSEBNY_FIELDSET_ROOM'); ?></legend>
                <?php echo $this->form->renderFieldset('details'); ?>
            </fieldset>
        </div>
        <div class="col-lg-6">
            <fieldset class="options-form">
                <legend><?php echo Text::_('COM_ZKUSEBNY_FIELDSET_OPERATION'); ?></legend>
                <?php echo $this->form->renderFieldset('operation'); ?>
            </fieldset>
            <div class="alert alert-info">
                <?php echo Text::_('COM_ZKUSEBNY_ROOM_READER_HELP'); ?><br>
                <code>POST <?php echo $this->escape(ComgateHelper::siteRoot() . 'api/index.php/v1/zkusebny/access/verify'); ?></code>
            </div>
        </div>
    </div>
    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
