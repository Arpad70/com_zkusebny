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

HTMLHelper::_('behavior.formvalidator');
HTMLHelper::_('behavior.keepalive');
?>
<div class="reservation-form">
  <h2><?php echo Text::_('COM_ZKUSEBNY_RESERVATION_CREATE_TITLE'); ?></h2>

  <form action="<?php echo Route::_('index.php?option=com_zkusebny&task=reservation.save'); ?>"
    method="post"
    class="form-validate form-horizontal"
    id="reservation-form">

    <?php echo $this->form->renderFieldset('details'); ?>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary">
        <?php echo Text::_('COM_ZKUSEBNY_RESERVE'); ?>
      </button>
      <a href="<?php echo Route::_('index.php?option=com_zkusebny&view=myreservations'); ?>" class="btn">
        <?php echo Text::_('JCANCEL'); ?>
      </a>
    </div>

    <?php echo HTMLHelper::_('form.token'); ?>
  </form>
</div>

<?php if ($this->oneSignalAppId !== '') : ?>
<script src="https://cdn.onesignal.com/sdks/OneSignalSDK.js" async></script>
<script>
  window.OneSignal = window.OneSignal || [];
  OneSignal.push(function () {
    OneSignal.init({ appId: <?php echo json_encode($this->oneSignalAppId); ?> });
    OneSignal.getUserId().then(function (playerId) {
      if (!playerId) {
        return;
      }
      var body = new URLSearchParams();
      body.append('player_id', playerId);
      body.append(<?php echo json_encode(Session::getFormToken()); ?>, '1');
      fetch(<?php echo json_encode(Route::_('index.php?option=com_zkusebny&task=push.register&format=json', false)); ?>, {
        method: 'POST',
        credentials: 'same-origin',
        body: body
      });
    });
  });
</script>
<?php endif; ?>
