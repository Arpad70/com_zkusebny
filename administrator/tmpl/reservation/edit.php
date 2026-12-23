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
use Zkusebny\Component\Zkusebny\Administrator\Helper\ZkusebnyHelper;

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

    <?php if (!empty($this->item->id)) : ?>
        <fieldset class="options-form">
            <legend><?php echo Text::_('COM_ZKUSEBNY_FIELDSET_SMS'); ?></legend>
            <?php if (!$this->sms) : ?>
                <p class="text-muted mb-0"><?php echo Text::_('COM_ZKUSEBNY_SMS_NONE'); ?></p>
            <?php else : ?>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th scope="col"><?php echo Text::_('COM_ZKUSEBNY_SMS_SENT_AT'); ?></th>
                                <th scope="col"><?php echo Text::_('COM_ZKUSEBNY_SMS_PHONE'); ?></th>
                                <th scope="col"><?php echo Text::_('COM_ZKUSEBNY_SMS_TEXT'); ?></th>
                                <th scope="col"><?php echo Text::_('COM_ZKUSEBNY_SMS_STATUS'); ?></th>
                                <th scope="col"><?php echo Text::_('COM_ZKUSEBNY_SMS_STATUS_AT'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($this->sms as $sms) :
                                $badge = match ($sms->status) {
                                    'delivered' => 'success',
                                    'sent'      => 'info',
                                    default     => 'danger',
                                };
                                $error = trim(($sms->error_code ?? '') . ($sms->error_message ? ': ' . $sms->error_message : ''));
                                ?>
                                <tr>
                                    <td class="text-nowrap"><?php echo $this->escape(ZkusebnyHelper::formatDate($sms->created_at)); ?></td>
                                    <td class="text-nowrap"><?php echo $this->escape($sms->phone); ?></td>
                                    <td><?php echo $this->escape($sms->message); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $badge; ?>"><?php echo Text::_('COM_ZKUSEBNY_SMS_STATUS_' . strtoupper($sms->status)); ?></span>
                                        <?php if ($error !== '') : ?>
                                            <br><small class="text-muted"><?php echo $this->escape($error); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-nowrap"><?php echo $this->escape(ZkusebnyHelper::formatDate($sms->status_at)); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </fieldset>
    <?php endif; ?>

    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
