<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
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

    <div class="alert alert-info">
        <p><?php echo \Joomla\CMS\Language\Text::_('COM_ZKUSEBNY_SETTINGS_URLS_INTRO'); ?></p>
        <ul class="mb-0">
            <li><?php echo \Joomla\CMS\Language\Text::_('COM_ZKUSEBNY_SETTINGS_URL_PUSH'); ?>
                <code><?php echo $this->escape(\Zkusebny\Component\Zkusebny\Administrator\Helper\ComgateHelper::pushUrl()); ?></code></li>
            <li><?php echo \Joomla\CMS\Language\Text::_('COM_ZKUSEBNY_SETTINGS_URL_READER'); ?>
                <code>POST <?php echo $this->escape(\Zkusebny\Component\Zkusebny\Administrator\Helper\ComgateHelper::siteRoot() . 'api/index.php/v1/zkusebny/access/verify'); ?></code>
                <br><small><?php echo \Joomla\CMS\Language\Text::_('COM_ZKUSEBNY_SETTINGS_URL_READER_ROOMS'); ?></small></li>
            <li><?php echo \Joomla\CMS\Language\Text::_('COM_ZKUSEBNY_SETTINGS_URL_SMS_WEBHOOK'); ?>
                <code><?php echo $this->escape(\Zkusebny\Component\Zkusebny\Administrator\Helper\SmsHelper::webhookUrl()); ?></code></li>
        </ul>
    </div>

    <?php foreach ($this->form->getFieldsets() as $fieldset) : ?>
        <fieldset class="options-form">
            <legend><?php echo $this->escape(\Joomla\CMS\Language\Text::_($fieldset->label)); ?></legend>
            <?php if (!empty($fieldset->description)) : ?>
                <p class="text-muted"><?php echo $this->escape(\Joomla\CMS\Language\Text::_($fieldset->description)); ?></p>
            <?php endif; ?>
            <?php echo $this->form->renderFieldset($fieldset->name); ?>
        </fieldset>
    <?php endforeach; ?>

    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
