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

require_once 'modules/OAuth2Clients/controller.php';

class CustomOAuth2ClientsController extends OAuth2ClientsController
{
    /**
     * Redirect existing portal clients to the portal edit view.
     * Non-portal clients fall through to default EditView behavior.
     */
    public function action_EditView()
    {
        if (!empty($this->bean->fetched_row) && $this->bean->allowed_grant_type === 'portal_authorization_code') {
            SugarApplication::redirect('index.php?module=OAuth2Clients&action=EditViewPortal&record=' . $this->bean->id);
        }
        $this->view = 'edit';
    }

    /** SinergiaCRM — Portal authentication (portal_authorization_code) OAuth2 clients. */
    public function action_EditViewPortal()
    {
        $this->view = 'edit';
    }

    /**
     * A secret only makes sense for confidential clients: for public clients
     * (SPA, mobile, desktop) it would be exposed anyway. The creation form
     * hides the field, and this drops it server-side so a crafted POST cannot
     * store a secret on a public client either.
     */
    public function action_save()
    {
        if (empty($this->bean->is_confidential)) {
            // A public client must not have a secret: validateClient() would
            // require it at authentication and break the app. Covers both a
            // crafted POST and unchecking the box on a client that had one.
            unset($_REQUEST['new_secret']);
            $this->bean->secret = '';
        }
        parent::action_save();
    }
}
