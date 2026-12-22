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
use Joomla\CMS\Session\Session;
use Zkusebny\Component\Zkusebny\Administrator\Helper\RoomHelper;
use Zkusebny\Component\Zkusebny\Administrator\Helper\ZkusebnyHelper;

if (empty($this->items)) {
    echo '<p>' . Text::_('COM_ZKUSEBNY_NO_RESERVATIONS') . '</p>';

    return;
}

$now         = ZkusebnyHelper::nowSql();
$token       = Session::getFormToken() . '=1';
$stateLabels = [
    ZkusebnyHelper::STATE_ACTIVE    => 'COM_ZKUSEBNY_ACTIVE',
    ZkusebnyHelper::STATE_FINISHED  => 'COM_ZKUSEBNY_ENDED',
    ZkusebnyHelper::STATE_CANCELLED => 'COM_ZKUSEBNY_CANCELED',
];
$confirm = htmlspecialchars(json_encode(Text::_('COM_ZKUSEBNY_CONFIRM_CANCEL')), ENT_QUOTES, 'UTF-8');
?>
<table class="table table-striped">
    <thead>
        <tr>
            <th><?php echo Text::_('COM_ZKUSEBNY_FIELD_SLOT_START'); ?></th>
            <th><?php echo Text::_('COM_ZKUSEBNY_FIELD_ROOM'); ?></th>
            <th><?php echo Text::_('COM_ZKUSEBNY_FIELD_PAID_HOURS'); ?></th>
            <th><?php echo Text::_('COM_ZKUSEBNY_FIELD_PRICE'); ?></th>
            <th><?php echo Text::_('COM_ZKUSEBNY_FIELD_STATE'); ?></th>
            <th><?php echo Text::_('COM_ZKUSEBNY_FIELD_PAYMENT'); ?></th>
            <th><?php echo Text::_('COM_ZKUSEBNY_ACTIONS'); ?></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($this->items as $item) : ?>
            <?php
            $active   = (int) $item->state === ZkusebnyHelper::STATE_ACTIVE;
            $paid     = (int) $item->payment_status === 1;
            $upcoming = $item->unlock_time > $now;
            ?>
            <tr>
                <td><?php echo HTMLHelper::_('date', $item->slot_start, 'd.m.Y H:i'); ?></td>
                <td>
                    <strong><?php echo $this->escape($item->room_title); ?></strong><br>
                    <small><?php echo $this->escape(implode(', ', array_filter([$item->location_title, RoomHelper::address($item)]))); ?></small>
                </td>
                <td><?php echo (int) $item->paid_hours; ?></td>
                <td><?php echo $this->escape(number_format((float) $item->price, 2, ',', ' ')); ?> Kč</td>
                <td><?php echo Text::_($stateLabels[(int) $item->state] ?? 'JUNDEFINED'); ?></td>
                <td><?php echo Text::_($paid ? 'COM_ZKUSEBNY_PAYMENT_STATUS_PAID' : 'COM_ZKUSEBNY_PAYMENT_STATUS_UNPAID'); ?></td>
                <td>
                    <?php if ($active && !$paid) : ?>
                        <a href="<?php echo Route::_('index.php?option=com_zkusebny&task=payment.pay&id=' . (int) $item->id . '&' . $token); ?>" class="btn btn-primary btn-sm">
                            <?php echo Text::_('COM_ZKUSEBNY_PAY'); ?>
                        </a>
                    <?php endif; ?>
                    <?php if ($active && $paid && !empty($item->access_code) && $item->real_end > $now) : ?>
                        <a href="<?php echo Route::_('index.php?option=com_zkusebny&task=access.qr&format=raw&id=' . (int) $item->id); ?>" class="btn btn-secondary btn-sm" target="_blank" rel="noopener">
                            <?php echo Text::_('COM_ZKUSEBNY_SHOW_QR'); ?>
                        </a>
                    <?php endif; ?>
                    <?php if ($active && $upcoming) : ?>
                        <a href="<?php echo Route::_('index.php?option=com_zkusebny&task=cancel.cancel&id=' . (int) $item->id . '&' . $token); ?>"
                            class="btn btn-danger btn-sm"
                            onclick="return confirm(<?php echo $confirm; ?>);">
                            <?php echo Text::_('COM_ZKUSEBNY_CANCEL'); ?>
                        </a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
