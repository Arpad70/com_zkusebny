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
use Zkusebny\Component\Zkusebny\Administrator\Helper\RoomHelper;

$this->getDocument()->getWebAssetManager()->useScript('multiselect');
$default = Text::_('COM_ZKUSEBNY_DEFAULT_VALUE');
?>
<form action="<?php echo Route::_('index.php?option=com_zkusebny&view=rooms'); ?>" method="post" name="adminForm" id="adminForm">
    <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
    <?php if (empty($this->items)) : ?>
        <div class="alert alert-info"><?php echo Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?></div>
    <?php else : ?>
    <table class="table table-striped">
        <thead>
            <tr>
                <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                <th class="w-1 text-center"><?php echo Text::_('JSTATUS'); ?></th>
                <th><?php echo Text::_('COM_ZKUSEBNY_FIELD_TITLE'); ?></th>
                <th><?php echo Text::_('COM_ZKUSEBNY_FIELD_LOCATION'); ?></th>
                <th><?php echo Text::_('COM_ZKUSEBNY_SETTINGS_PRICE_PER_HOUR'); ?></th>
                <th><?php echo Text::_('COM_ZKUSEBNY_SETTINGS_PACKUP_MINUTES'); ?></th>
                <th><?php echo Text::_('COM_ZKUSEBNY_SETTINGS_SHELLY_IP'); ?></th>
                <th class="w-1"><?php echo Text::_('JGRID_HEADING_ID'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($this->items as $i => $item) : ?>
                <tr>
                    <td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, $item->id); ?></td>
                    <td class="text-center"><?php echo HTMLHelper::_('jgrid.published', $item->published, $i, 'rooms.', true); ?></td>
                    <td><a href="<?php echo Route::_('index.php?option=com_zkusebny&task=room.edit&id=' . (int) $item->id); ?>"><?php echo $this->escape($item->title); ?></a></td>
                    <td>
                        <?php echo $this->escape($item->location_title); ?>
                        <?php if ((int) $item->location_published !== 1) : ?>
                            <span class="badge bg-secondary"><?php echo Text::_('JUNPUBLISHED'); ?></span>
                        <?php endif; ?>
                        <br><small class="text-muted"><?php echo $this->escape(RoomHelper::address($item)); ?></small>
                    </td>
                    <td><?php echo $item->price_per_hour === null ? $default . ' (' . $this->escape(number_format(RoomHelper::pricePerHour(null), 2, ',', ' ')) . ' Kč)' : $this->escape(number_format((float) $item->price_per_hour, 2, ',', ' ')) . ' Kč'; ?></td>
                    <td><?php echo $item->packup_minutes === null ? $default . ' (' . RoomHelper::packupMinutes(null) . ')' : (int) $item->packup_minutes; ?></td>
                    <td><?php echo $item->shelly_ip !== '' ? '<code>' . $this->escape($item->shelly_ip) . '</code>' : '–'; ?></td>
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
