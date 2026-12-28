<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Administrator\Field;

\defined('_JEXEC') or die;

use Joomla\CMS\Form\FormField;
use Zkusebny\Component\Zkusebny\Administrator\Helper\SmsHelper;

/**
 * Adresa webhooku pro doručenky TopSMS, jen ke zkopírování.
 *
 * Pole nemá atribut name, takže se neodesílá a neukládá do nastavení.
 */
class SmswebhookurlField extends FormField
{
    protected $type = 'Smswebhookurl';

    protected function getInput()
    {
        return '<input type="text" class="form-control" readonly'
            . ' id="' . htmlspecialchars($this->id, ENT_QUOTES, 'UTF-8') . '"'
            . ' value="' . htmlspecialchars(SmsHelper::webhookUrl(), ENT_QUOTES, 'UTF-8') . '"'
            . ' onfocus="this.select()">';
    }
}
