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
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

require_once 'include/SugarObjects/forms/FormBase.php';

// STIC-Custom 20261223 ART - Create record from popup
// https://github.com/SinergiaTIC/SinergiaCRM/pull/1679
// FormBase class for the Notes module, used to handle the creation of new records from the popup view.
#[\AllowDynamicProperties]
class NotesFormBase extends FormBase
{
    public $moduleName = 'Notes';
    public $objectName = 'Note';

    /**
     * Saves a new note created from a popup form
     *
     * @param string $prefix
     * @param bool $redirect
     * @param bool $useRequired
     * @return SugarBean|null The saved bean or null when the save is not performed
     */
    public function handleSave($prefix, $redirect = true, $useRequired = false)
    {
        require_once 'include/formbase.php';

        if (!ACLController::checkAccess('Notes', 'edit', true)) {
            ACLController::displayNoAccess();
            return null;
        }

        $focus = BeanFactory::newBean('Notes');

        if ($useRequired && !checkRequired($prefix, array_keys($focus->required_fields))) {
            return null;
        }

        $focus = populateFromPost($prefix, $focus);

        // Avoid unsafe attachment names (e.g. executable extensions configured in upload_badext)
        if (!empty($focus->filename)) {
            $focus->safeAttachmentName();
        }

        $focus->save();

        return $focus;
    }
}
// END STIC-Custom
