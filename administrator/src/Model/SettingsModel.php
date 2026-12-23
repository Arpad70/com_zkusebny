<?php

/**
 * @package     com_zkusebny
 * @author      Arpád Horák <info@arpad-horak.cz>
 * @link        https://arpad-horak.cz
 * @license     GPL-3.0-or-later
 */

namespace Zkusebny\Component\Zkusebny\Administrator\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\FormModel;
use Zkusebny\Component\Zkusebny\Administrator\Helper\ZkusebnyHelper;

/**
 * Nastavení komponenty uložené v tabulce #__zkusebny_config.
 */
class SettingsModel extends FormModel
{
    /** Tajné hodnoty se do formuláře neposílají; prázdné pole při uložení = ponechat původní. */
    private const SECRETS = ['topsms_secret', 'topsms_webhook_secret', 'onesignal_api_key', 'comgate_secret'];

    public function getForm($data = [], $loadData = true)
    {
        $form = $this->loadForm('com_zkusebny.settings', 'settings', ['control' => 'jform', 'load_data' => $loadData]);

        return empty($form) ? false : $form;
    }

    protected function loadFormData()
    {
        $data = Factory::getApplication()->getUserState('com_zkusebny.settings.data', []);

        if (empty($data)) {
            $db    = $this->getDatabase();
            $query = $db->getQuery(true)
                ->select([$db->quoteName('key'), $db->quoteName('value')])
                ->from($db->quoteName('#__zkusebny_config'));
            $data  = $db->setQuery($query)->loadAssocList('key', 'value') ?: [];
        }

        foreach (self::SECRETS as $key) {
            $data[$key] = '';
        }

        return $data;
    }

    public function save(array $data): bool
    {
        $form = $this->getForm([], false);

        if (!$form) {
            return false;
        }

        $db = $this->getDatabase();

        try {
            foreach ($form->getFieldset() as $field) {
                $key = $field->fieldname;

                if (!\array_key_exists($key, $data)) {
                    continue;
                }

                $value = trim((string) $data[$key]);


                if (\in_array($key, self::SECRETS, true) && $value === '') {
                    continue;
                }

                $query = 'INSERT INTO ' . $db->quoteName('#__zkusebny_config')
                    . ' (' . $db->quoteName('key') . ', ' . $db->quoteName('value') . ') VALUES (:k, :v)'
                    . ' ON DUPLICATE KEY UPDATE ' . $db->quoteName('value') . ' = VALUES(' . $db->quoteName('value') . ')';
                $stmt  = $db->getQuery(true)->setQuery($query)->bind(':k', $key)->bind(':v', $value);
                $db->setQuery($stmt)->execute();
            }
        } catch (\Throwable $e) {
            $this->setError($e->getMessage());

            return false;
        }

        ZkusebnyHelper::resetConfig();

        return true;
    }
}
