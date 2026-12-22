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

// Workflow action internal labels must be defined as the action class/file name
$mod_strings['LBL_SENDMESSAGE'] = 'Send message';
$mod_strings['LBL_PORTALACTIONS'] = 'Portal actions';

// Authentication portal
$mod_strings['LBL_STIC_PORTAL_ACTIONS_TYPE'] = 'Action';
$mod_strings['LBL_STIC_PORTAL_ACTIONS_TARGET_APP'] = 'Target app for redirect';
$mod_strings['LBL_STIC_PORTAL_ACTIONS_GENERIC_APP'] = 'Generic (no specific app)';
$mod_strings['LBL_STIC_PORTAL_ACTIONS_INVITATION'] = 'Send invitation';
$mod_strings['LBL_STIC_PORTAL_ACTIONS_RESET'] = 'Send password reset request';
$mod_strings['LBL_STIC_PORTAL_ACTIONS_MODULES_HELP'] = 'This action only applies to workflows on the Contacts and Accounts modules.';
$mod_strings['LBL_STIC_PORTAL_ACTIONS_TEMPLATE_DEFAULT'] = 'Default (from Portal Configuration)';
$mod_strings['LBL_STIC_PORTAL_ACTIONS_TYPE_HELP'] = '<b>Send invitation:</b> Sends a welcome email with the portal URL, the username and a password setup link, valid for 24 hours. The email template can be customized in <i>Administration > Portal configuration > Email templates > Portal credentials (Contacts/Accounts)</i>.<br><br><b>Send password reset request:</b> Sends an email with a password setup link, valid for 1 hour. The email template can be customized in <i>Administration > Portal Configuration > Email Templates > Password reset</i>.<br><br>In both cases, the portal username is auto-set from the account\'s email if empty, and the portal access is automatically enabled.';
$mod_strings['LBL_STIC_PORTAL_ACTIONS_TARGET_APP_HELP'] = 'After setting the password, the account is redirected to the selected external application via OAuth2 authorization code flow.<br><br>To add a new app, go to <i>Administration > OAuth2 clients > New portal client (authorization code)</i> and fill <i>Name</i> and <i>Redirect URL</i> fields. After saving, the app will appear in the dropdown.<br><br>Choose <i>Generic (no specific app)</i> to skip the redirect and show the portal login page instead.';
$mod_strings['LBL_STIC_PORTAL_ACTIONS_INDIVIDUAL_HELP'] = 'Checked (recommended): one email per record, so each recipient only sees their own address. Unchecked: a single email with every recipient address exposed in the "To" field.';
$mod_strings['LBL_STIC_PORTAL_ACTIONS_TEMPLATE_HELP'] = 'Defaults to the template selected in Portal Configuration for the current action type. Select another one to override it for the workflow. Variables available in the template:<ul><li>Any field of the base module (Contacts / Accounts), including custom fields created in Studio, e.g. $contact_first_name, $account_name</li><li><b>$portal_app_name</b>: target app name (falls back to the portal title)</li><li><b>$portal_address</b>: portal/app URL</li><li><b>$portal_reset_link</b>: password setup link or reset link</li><li><b>$portal_title</b>: portal title</li></ul>';

// Signatures 
$mod_strings['LBL_SENDTOSIGN'] = 'Send to sign';
$mod_strings['LBL_SENDTOSIGN_SIGNATURE'] = 'Signature process';
$mod_strings['LBL_SENDTOSIGN_ACTION_TYPE'] = 'Action type';
$mod_strings['LBL_SENDTOSIGN_ADD_ONLY'] = 'Add to signature process';
$mod_strings['LBL_SENDTOSIGN_ADD_AND_EMAIL'] = 'Add to signature process and send email';
