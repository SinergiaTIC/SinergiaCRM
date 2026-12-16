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

require_once 'modules/Users/views/view.list.php';
require_once 'SticInclude/Views.php';

class CustomUsersViewList extends UsersViewList
{
    public function __construct()
    {
        parent::__construct();
    }

    public function preDisplay()
    {
        parent::preDisplay();

        SticViews::preDisplay($this);

        // Disable the Delete and Send Email options
        $this->lv->delete = false;
        $this->lv->email = false;
        
        // Write here the SinergiaCRM code that must be executed for this module and view
        include_once "modules/stic_Remittances/Utils.php";
        stic_RemittancesUtils::fillDynamicListForIssuingOrganizations(true);
    }

    public function display()
    {
        global $sugar_config;

        // One-shot confirmation message after unlocking users manually
        if (!empty($_SESSION['stic_users_unlocked_flash'])) {
            unset($_SESSION['stic_users_unlocked_flash']);
            echo '<p class="success">' . translate('LBL_USERS_UNLOCKED_MSG', 'Users') . '</p>';
        }

        // Flags used by SticUtils.js to show the "Unlock users" button only when the
        // lockout feature is enabled and there is at least one locked user. The Users
        // list view is restricted to admins, so no additional permission check is needed here
        require_once 'custom/modules/Users/SticUserLockoutUtils.php';
        $userLockoutHasLockedUsers = SticUserLockoutUtils::countLockedUsers() > 0;
        echo '<script>'
            . ' var userLockoutEnabled = ' . (!empty($sugar_config['userlockout']['enabled']) ? 'true' : 'false') . ';'
            . ' var userLockoutHasLockedUsers = ' . ($userLockoutHasLockedUsers ? 'true' : 'false') . ';'
            . '</script>';

        parent::display();

        SticViews::display($this);
        
        // Write here the SinergiaCRM code that must be executed for this module and view
        echo getVersionedScript("custom/modules/Users/SticUtils.js");
    }
}

