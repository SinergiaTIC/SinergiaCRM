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

require_once 'modules/OAuth2Clients/views/view.edit.php';

class CustomOAuth2ClientsViewEdit extends OAuth2ClientsViewEdit
{
    /**
     * Portal client form: a confidential client needs a secret, so a secure one
     * is generated server-side on creation and rendered read-only (the user
     * must copy it: only its hash is stored). Non-confidential clients get no
     * secret at all (hidden field, ignored on save).
     */
    public function display()
    {
        parent::display();
        if ($this->type === 'editportal') {
            echo getVersionedScript('custom/modules/OAuth2Clients/SticUtils.js');
        }
    }

    public function preDisplay()
    {
        parent::preDisplay();
        if ($this->type === 'editportal') {
            $isNew = empty($this->bean->id);
            $this->ev->ss->assign('PORTAL_SECRET_IS_NEW', $isNew ? '1' : '0');
            $this->ev->ss->assign('PORTAL_AUTO_SECRET', $isNew ? bin2hex(random_bytes(32)) : '');
        }
    }

    public function getMetaDataFile()
    {
        if ($this->bean && $this->bean->allowed_grant_type === 'portal_authorization_code') {
            $this->type = 'editportal';
        } elseif (!empty($_REQUEST['action']) && $_REQUEST['action'] === 'EditViewPortal' && empty($this->bean->id)) {
            $this->bean->allowed_grant_type = 'portal_authorization_code';
            $this->type = 'editportal';
        } elseif (!empty($_REQUEST['action']) && $_REQUEST['action'] === 'EditViewPortal' && $this->bean->allowed_grant_type !== 'portal_authorization_code') {
            // Existing non-portal client: redirect to normal edit view
            SugarApplication::redirect('index.php?module=OAuth2Clients&action=EditView&record=' . $this->bean->id);
        }
        return parent::getMetaDataFile();
    }
}
