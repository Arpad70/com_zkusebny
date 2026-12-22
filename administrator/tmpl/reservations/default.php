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
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Zkusebny\Component\Zkusebny\Administrator\Helper\ZkusebnyHelper;

$this->getDocument()->getWebAssetManager()->useScript('multiselect');

$user        = $this->getCurrentUser();
$canEdit     = $user->authorise('core.edit', 'com_zkusebny');
$canChange   = $user->authorise('core.edit.state', 'com_zkusebny');
$stateLabels = [
    ZkusebnyHelper::STATE_ACTIVE    => ['COM_ZKUSEBNY_ACTIVE', 'success'],
    ZkusebnyHelper::STATE_FINISHED  => ['COM_ZKUSEBNY_ENDED', 'secondary'],
    ZkusebnyHelper::STATE_CANCELLED => ['COM_ZKUSEBNY_CANCELED', 'danger'],
];
$confirm = htmlspecialchars(json_encode(Text::_('COM_ZKUSEBNY_CONFIRM_CANCEL')), ENT_QUOTES, 'UTF-8');
?>
<form action="<?php echo Route::_('index.php?option=com_zkusebny&view=reservations'); ?>" method="post" name="adminForm" id="adminForm">
    <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
    <?php if (empty($this->items)) : ?>
        <div class="alert alert-info"><?php echo Text::_('COM_ZKUSEBNY_NO_RESERVATIONS_FOUND'); ?></div>
    <?php else : ?>
    <table class="table table-striped" id="reservationList">
        <thead>
            <tr>
                <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                <th><?php echo Text::_('COM_ZKUSEBNY_FIELD_SLOT_START'); ?></th>
                <th><?php echo Text::_('COM_ZKUSEBNY_FIELD_ROOM'); ?></th>
                <th><?php echo Text::_('COM_ZKUSEBNY_FIELD_PAID_HOURS'); ?></th>
                <th><?php echo Text::_('COM_ZKUSEBNY_FIELD_USER'); ?></th>
                <th><?php echo Text::_('COM_ZKUSEBNY_FIELD_STATE'); ?></th>
                <th><?php echo Text::_('COM_ZKUSEBNY_FIELD_PAYMENT'); ?></th>
                <th><?php echo Text::_('COM_ZKUSEBNY_ACTIONS'); ?></th>
                <th class="w-1"><?php echo Text::_('JGRID_HEADING_ID'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($this->items as $i => $item) : ?>
                <?php [$label, $badge] = $stateLabels[(int) $item->state] ?? ['JUNDEFINED', 'light']; ?>
                <tr>
                    <td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, $item->id); ?></td>
                    <td>
                        <?php $date = HTMLHelper::_('date', $item->slot_start, 'd.m.Y H:i'); ?>
                        <?php if ($canEdit) : ?>
                            <a href="<?php echo Route::_('index.php?option=com_zkusebny&task=reservation.edit&id=' . (int) $item->id); ?>"><?php echo $date; ?></a>
                        <?php else : ?>
                            <?php echo $date; ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php echo $this->escape($item->room_title); ?><br>
                        <small class="text-muted"><?php echo $this->escape(implode(', ', array_filter([$item->location_title, $item->location_city]))); ?></small>
                    </td>
                    <td><?php echo (int) $item->paid_hours; ?></td>
                    <td><?php echo $this->escape($item->user_name); ?></td>
                    <td><span class="badge bg-<?php echo $badge; ?>"><?php echo Text::_($label); ?></span></td>
                    <td>
                        <?php if ((int) $item->payment_status === 1) : ?>
                            <span class="badge bg-success"><?php echo Text::_('COM_ZKUSEBNY_PAYMENT_STATUS_PAID'); ?></span>
                        <?php else : ?>
                            <span class="badge bg-warning text-dark"><?php echo Text::_('COM_ZKUSEBNY_PAYMENT_STATUS_UNPAID'); ?></span>
                        <?php endif; ?>
                        <?php echo $this->escape(number_format((float) $item->price, 2, ',', ' ')); ?> Kč
                    </td>
                    <td>
                        <?php if ($canChange && (int) $item->state === ZkusebnyHelper::STATE_ACTIVE) : ?>
                            <a href="<?php echo Route::_('index.php?option=com_zkusebny&task=reservation.cancelReservation&id=' . (int) $item->id . '&' . Session::getFormToken() . '=1'); ?>"
                                class="btn btn-outline-danger btn-sm"
                                onclick="return confirm(<?php echo $confirm; ?>);">
                                <?php echo Text::_('COM_ZKUSEBNY_CANCEL'); ?>
                            </a>
                        <?php endif; ?>
                        <?php if ($canEdit && (int) $item->state === ZkusebnyHelper::STATE_ACTIVE && (int) $item->payment_status === 1) : ?>
                            <a href="<?php echo Route::_('index.php?option=com_zkusebny&task=reservation.resendAccess&id=' . (int) $item->id . '&' . Session::getFormToken() . '=1'); ?>"
                                class="btn btn-outline-secondary btn-sm">
                                <?php echo Text::_('COM_ZKUSEBNY_RESEND_QR'); ?>
                            </a>
                        <?php endif; ?>
                    </td>
                    <td><?php echo (int) $item->id; ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <?php echo $this->pagination ? $this->pagination->getListFooter() : ''; ?>

    <input type="hidden" name="task" value="">
    <input type="hidden" name="boxchecked" value="0">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
