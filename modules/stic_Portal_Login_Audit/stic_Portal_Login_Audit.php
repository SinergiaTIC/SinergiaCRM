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
#[\AllowDynamicProperties]
class stic_Portal_Login_Audit extends Basic
{
    public $new_schema = true;
    public $module_dir = 'stic_Portal_Login_Audit';
    public $object_name = 'stic_Portal_Login_Audit';
    public $table_name = 'stic_portal_login_audit';
    public $importable = false;
    public $disable_row_level_security = true; // to ensure that modules created and deployed under CE will continue to function under team security if the instance is upgraded to PRO

    public $id;
    public $name;
    public $date_entered;
    public $date_modified;
    public $modified_user_id;
    public $modified_by_name;
    public $created_by;
    public $created_by_name;
    public $description;
    public $deleted;
    public $SecurityGroups;
    public $created_by_link;
    public $modified_user_link;
    public $assigned_user_id;
    public $assigned_user_name;
    public $assigned_user_link;
    public $parent_name;
    public $parent_type;
    public $parent_id;
    public $username;
    public $ip_address;
    public $user_agent;
    public $success;
    public $failure_reason;
    public $auth_method;
    public $oauth_client_id;
    public $oauth_client_name;

    public function ACLAccess($view, $is_owner = 'not_set', $in_group = 'not_set')
    {
        global $current_user;
        // Admin-only module (see SticModules.php $adminOnlyList): admins always
        // have full access; non-admins are rejected at the controller level.
        if (is_admin($current_user)) return true;
        $view = strtolower((string) $view);
        if (in_array($view, array('edit', 'editview', 'popupeditview', 'save', 'delete', 'import', 'massupdate', 'duplicate'), true)) {
            return false;
        }
        return parent::ACLAccess($view, $is_owner, $in_group);
    }

    /**
     * Translate parent_type, failure_reason and auth_method for list view
     * display using the dropdowns defined in the application language.
     */
    public function get_list_view_data()
    {
        $data = parent::get_list_view_data();
        global $app_list_strings;
        // Translate parent_type module name using moduleList (SinergiaCRM labels)
        if (!empty($data['PARENT_TYPE'])) {
            $data['PARENT_TYPE'] = $app_list_strings['moduleList'][$data['PARENT_TYPE']] ?? $data['PARENT_TYPE'];
        }
        // Translate failure_reason
        if (isset($data['FAILURE_REASON']) && !empty($data['FAILURE_REASON'])) {
            $data['FAILURE_REASON'] = $app_list_strings['stic_portal_failure_reason_list'][$data['FAILURE_REASON']] ?? $data['FAILURE_REASON'];
        }
        // Translate auth_method
        if (isset($data['AUTH_METHOD']) && !empty($data['AUTH_METHOD'])) {
            $data['AUTH_METHOD'] = $app_list_strings['stic_portal_auth_actions_list'][$data['AUTH_METHOD']] ?? $data['AUTH_METHOD'];
        }
        return $data;
    }

    public function bean_implements($interface)
    {
        switch ($interface) {
            case 'ACL':
                return true;
        }
        return false;
    }
}
