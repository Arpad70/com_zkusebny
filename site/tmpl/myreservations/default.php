<?php

/**
 * @package     com_zkusebny
 * @license     GPL-2.0-or-later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Zkusebny\Component\Zkusebny\Administrator\Helper\ZkusebnyHelper;

if (empty($this->items)) {
    echo '<p>' . Text::_('COM_ZKUSEBNY_NO_RESERVATIONS') . '</p>';

    return;
}

$now         = ZkusebnyHelper::nowSql();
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
            <th><?php echo Text::_('COM_ZKUSEBNY_FIELD_PAID_HOURS'); ?></th>
            <th><?php echo Text::_('COM_ZKUSEBNY_FIELD_STATE'); ?></th>
            <th><?php echo Text::_('COM_ZKUSEBNY_ACTIONS'); ?></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($this->items as $item) : ?>
            <tr>
                <td><?php echo HTMLHelper::_('date', $item->slot_start, 'd.m.Y H:i'); ?></td>
                <td><?php echo (int) $item->paid_hours; ?></td>
                <td><?php echo Text::_($stateLabels[(int) $item->state] ?? 'JUNDEFINED'); ?></td>
                <td>
                    <?php if ((int) $item->state === ZkusebnyHelper::STATE_ACTIVE && $item->unlock_time > $now) : ?>
                        <a href="<?php echo Route::_('index.php?option=com_zkusebny&task=cancel.cancel&id=' . (int) $item->id . '&' . Session::getFormToken() . '=1'); ?>"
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
