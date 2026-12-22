<?php

/**
 * @package     com_zkusebny
 * @license     GPL-2.0-or-later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;

$this->getDocument()->getWebAssetManager()
    ->useScript('keepalive')
    ->useScript('form.validate')
    ->useScript('showon');
?>
<form action="<?php echo Route::_('index.php?option=com_zkusebny&view=settings'); ?>"
    method="post" name="adminForm" id="adminForm" class="form-validate">

    <?php foreach ($this->form->getFieldsets() as $fieldset) : ?>
        <fieldset class="options-form">
            <legend><?php echo $this->escape(\Joomla\CMS\Language\Text::_($fieldset->label)); ?></legend>
            <?php echo $this->form->renderFieldset($fieldset->name); ?>
        </fieldset>
    <?php endforeach; ?>

    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
