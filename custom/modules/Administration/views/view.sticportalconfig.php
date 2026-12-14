<?php
/**
 * This file is part of SinergiaCRM.
 * SinergiaCRM is a work developed by SinergiaTIC Association, based on SuiteCRM.
 * Copyright (C) 2013 - 2023 SinergiaTIC Association
 *
 * This program is free software; you can redistribute it and/or modify it under
 * the terms of the GNU Affero General Public License version 3 as published by the
 * Free Software Foundation.
 *
 * This program is distributed in the hope that it will be useful, but WITHOUT
 * ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS
 * FOR A PARTICULAR PURPOSE. See the GNU Affero General Public License for more
 * details.
 *
 * You should have received a copy of the GNU Affero General Public License along with
 * this program; if not, see http://www.gnu.org/licenses or write to the Free
 * Software Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston, MA
 * 02110-1301 USA.
 *
 * You can contact SinergiaTIC Association at email address info@sinergiacrm.org.
 */
if (!defined('sugarEntry') || !sugarEntry) die('Not A Valid Entry Point');
require_once 'include/MVC/View/SugarView.php';
require_once 'SticInclude/Portal/ConfigUtils.php';
require_once 'SticInclude/Portal/AuthUtils.php';

class AdministrationViewSticportalconfig extends SugarView
{
    public function preDisplay()
    {
        global $current_user;
        if (!is_admin($current_user)) {
            sugar_die("Unauthorized access to administration.");
        }
        $this->ss->assign('RETURN_MODULE', 'Administration');
        $this->ss->assign('RETURN_ACTION', 'index');
        // One-time token for the config forms (save / clear lockouts / clear sessions)
        if (empty($_SESSION['stic_portal_config_token'])) {
            $_SESSION['stic_portal_config_token'] = bin2hex(random_bytes(16));
        }
        $this->ss->assign('PORTAL_CONFIG_TOKEN', $_SESSION['stic_portal_config_token']);
    }

    public function display()
    {
        global $mod_strings, $app_strings;

        $settings = SticPortalConfigUtils::getAll();
        $logoUrl  = SticPortalConfigUtils::getLogoUrl();
        $emailTemplates = $this->getEmailTemplates();

        $this->ss->assign('MOD', $mod_strings);
        $this->ss->assign('APP', $app_strings);
        $this->ss->assign('SETTINGS', $settings);
        $this->ss->assign('LOGO_URL', $logoUrl);
        // One-time error message from a failed logo upload
        $logoError = $_SESSION['stic_portal_config_error'] ?? '';
        unset($_SESSION['stic_portal_config_error']);
        $this->ss->assign('PORTAL_LOGO_ERROR', $logoError);
        $this->ss->assign('EMAIL_TEMPLATES', $emailTemplates);
        $this->ss->assign('USERNAME_FIELDS_CONTACTS', $this->getUsernameFieldOptions('Contacts'));
        $this->ss->assign('USERNAME_FIELDS_ACCOUNTS', $this->getUsernameFieldOptions('Accounts'));
        require_once 'SticInclude/Portal/ConfigUtils.php';
        $this->ss->assign('LOCKED_IPS', SticPortalConfigUtils::getLockedIps());

        echo $this->ss->fetch('custom/modules/Administration/templates/SticPortalConfig.tpl');
    }

    protected function getEmailTemplates()
    {
        global $db;
        $templates = ['' => '--None--'];
        $r = $db->query("SELECT id, name FROM email_templates WHERE type='email' AND email_templates.deleted=0 ORDER BY name");
        while ($row = $db->fetchByAssoc($r)) {
            $templates[$row['id']] = $row['name'];
        }
        return $templates;
    }

    /**
     * Selectable sources for the default portal username: the primary email
     * plus every DB-backed varchar/text field of the module (the portal
     * infrastructure fields themselves are excluded).
     *
     * @param string $module Contacts or Accounts.
     * @return array field name => translated label.
     */
    protected function getUsernameFieldOptions($module)
    {
        $emailLabel = translate('LBL_STIC_PORTAL_USERNAME_FIELD_EMAIL', 'Administration');
        $bean = BeanFactory::newBean($module);
        if (!$bean) {
            return array('email' => $emailLabel);
        }
        $options = array();
        foreach ($bean->field_defs as $name => $def) {
            if (!in_array($def['type'] ?? '', array('varchar', 'text'), true)) continue;
            if (strpos($name, 'stic_portal_') === 0) continue;
            // Sensitive and write-only fields must never become the portal
            // username source (e.g. legacy plaintext passwords).
            if (!empty($def['sensitive']) || !empty($def['write_only'])) continue;
            if (isset($def['source']) && $def['source'] === 'non-db') continue;
            if (in_array($name, array('id', 'deleted', 'created_by', 'modified_user_id', 'assigned_user_id'), true)) continue;
            if (isset($def['dbType']) && in_array($def['dbType'], array('id'), true)) continue;
            $label = isset($def['vname']) && $def['vname'] !== '' ? rtrim(translate($def['vname'], $module), ':') : $name;
            $options[$name] = $label !== '' ? $label : $name;
        }
        asort($options);
        return array('email' => $emailLabel) + $options;
    }
}
