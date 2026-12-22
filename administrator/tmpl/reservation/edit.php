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

$this->getDocument()->getWebAssetManager()
    ->useScript('keepalive')
    ->useScript('form.validate');
?>
<form action="<?php echo Route::_('index.php?option=com_zkusebny&layout=edit&id=' . (int) $this->item->id); ?>"
    method="post" name="adminForm" id="adminForm" class="form-validate">

    <div class="row">
        <div class="col-lg-8">
            <fieldset class="options-form">
                <legend><?php echo Text::_('COM_ZKUSEBNY_FIELDSET_RESERVATION_DETAILS'); ?></legend>
                <?php echo $this->form->renderFieldset('details'); ?>
            </fieldset>
        </div>
        <?php if (!empty($this->item->id)) : ?>
            <div class="col-lg-4">
                <fieldset class="options-form">
                    <legend><?php echo Text::_('COM_ZKUSEBNY_FIELDSET_COMPUTED'); ?></legend>
                    <?php echo $this->form->renderFieldset('computed'); ?>
                </fieldset>
            </div>
        <?php endif; ?>
    </div>

    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
