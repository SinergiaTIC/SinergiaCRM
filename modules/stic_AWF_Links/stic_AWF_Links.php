<?php
/**
 *
 * SugarCRM Community Edition is a customer relationship management program developed by
 * SugarCRM, Inc. Copyright (C) 2004-2013 SugarCRM Inc.
 *
 * SuiteCRM is an extension to SugarCRM Community Edition developed by SalesAgility Ltd.
 * Copyright (C) 2011 - 2018 SalesAgility Ltd.
 *
 * This program is free software; you can redistribute it and/or modify it under
 * the terms of the GNU Affero General Public License version 3 as published by the
 * Free Software Foundation with the addition of the following permission added
 * to Section 15 as permitted in Section 7(a): FOR ANY PART OF THE COVERED WORK
 * IN WHICH THE COPYRIGHT IS OWNED BY SUGARCRM, SUGARCRM DISCLAIMS THE WARRANTY
 * OF NON INFRINGEMENT OF THIRD PARTY RIGHTS.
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
 * You can contact SugarCRM, Inc. headquarters at 10050 North Wolfe Road,
 * SW2-130, Cupertino, CA 95014, USA. or at email address contact@sugarcrm.com.
 *
 * The interactive user interfaces in modified source and object code versions
 * of this program must display Appropriate Legal Notices, as required under
 * Section 5 of the GNU Affero General Public License version 3.
 *
 * In accordance with Section 7(b) of the GNU Affero General Public License version 3,
 * these Appropriate Legal Notices must retain the display of the "Powered by
 * SugarCRM" logo and "Supercharged by SuiteCRM" logo. If the display of the logos is not
 * reasonably feasible for technical reasons, the Appropriate Legal Notices must
 * display the words "Powered by SugarCRM" and "Supercharged by SuiteCRM".
 */


class stic_AWF_Links extends Basic
{
    public $new_schema = true;
    public $module_dir = 'stic_AWF_Links';
    public $object_name = 'stic_AWF_Links';
    public $table_name = 'stic_awf_links';
    public $importable = false;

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
    public $created_by_link;
    public $modified_user_link;
    public $assigned_user_id;
    public $assigned_user_name;
    public $assigned_user_link;
    public $SecurityGroups;
    public $sequence_number;
    public $parent_name;
    public $parent_type;
    public $parent_id;
    public $record_action;
    public $submitted_data;

    public $is_automated_save = false;
    
    public $parent_type_translated;
	
    public function bean_implements($interface)
    {
        switch($interface)
        {
            case 'ACL':
                return true;
        }

        return false;
    }

    public function cleanBean()
    {
        // Protect the submitted data JSON from HTML sanitization.
        // submitted_data stores an internal JSON document (not user HTML). cleanBean()
        // runs purify_html() on it, treating it as HTML: tag-like sequences inside field
        // labels/values (e.g. 'A&B<s>xxx:</' snippets in a form label or a record value)
        // are stripped or mangled ('<script>' even empties the whole document) and the
        // JSON ends up corrupted. The read path (getLinkDataHtml) re-decodes entities,
        // so keeping the raw JSON is safe. Same pattern as stic_AWF_Forms::cleanBean().

        $submittedDataBackup = $this->submitted_data ?? null;
        $this->submitted_data = null;
        parent::cleanBean();
        if ($submittedDataBackup !== null) {
            $this->submitted_data = $submittedDataBackup;
        }
    }
    
    public function save($check_notify = false)
    {
        // Persist the submitted data JSON bit-for-bit.
        // The generic write applies from_html() (via DBManager::quote()) to every field:
        // entity-like sequences inside JSON values (e.g. "&quot;" typed by a user, which
        // strip_tags sanitization does not remove) decode into raw quotes and corrupt the
        // stored JSON, exactly like the old configuration corruption in stic_AWF_Forms.
        // Entity-like sequences inside JSON values are normalized first (same helper as
        // stic_AWF_Forms) and the pristine bytes are restored with a targeted UPDATE
        // after the standard write (raw MySQL escaping, since DBManager::quote()
        // decodes entities).

        $submittedDataPristine = is_string($this->submitted_data ?? null) ? $this->submitted_data : null;
        // New records (the automated save flow) have no fetched value: any set data counts as new.
        $submittedDataModified = $submittedDataPristine !== null &&
                                 $submittedDataPristine !== ($this->fetched_row['submitted_data'] ?? null);

        if ($submittedDataModified) {
            require_once "modules/stic_AWF_Forms/Utils.php";
            $submittedDataPristine = stic_AWF_FormsUtils::normalizeConfigurationJson($submittedDataPristine);
            $this->submitted_data = $submittedDataPristine;
        }

        $saveResult = parent::save($check_notify);

        // Restore pristine JSON bytes only when the data was explicitly set on the bean.
        if ($submittedDataModified) {
            global $db;
            $mysqli = $db->getDatabase();
            $escape = function_exists("mysqli_real_escape_string") && $mysqli !== null
                ? fn (string $v): string => mysqli_real_escape_string($mysqli, $v)
                : fn (string $v): string => addslashes($v);
            $safeId = $escape($this->id);
            $safeSubmittedData = $escape($submittedDataPristine);
            $db->query("UPDATE stic_awf_links SET submitted_data = '$safeSubmittedData' WHERE id = '$safeId' AND deleted = 0");
        }

        return $saveResult;
    }

    /**
     * Enable "edit" only in automated saving.
     * @param string $view
     * @param string $is_owner
     * @param string $in_group
     */
    public function ACLAccess($view, $is_owner = 'not_set', $in_group = 'not_set')
    {
        $editViews = ['edit', 'editview', 'save'];
        if (in_array(strtolower($view), $editViews)) {
            if ($this->is_automated_save) {
                return true;
            }
            return false;
        }
        return parent::ACLAccess($view, $is_owner, $in_group);
    }
}
