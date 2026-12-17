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

// SinergiaCRM admin section
$mod_strings['LBL_SINERGIACRM_TAB_TITLE'] = 'SinergiaCRM';
$mod_strings['LBL_SINERGIACRM_TAB_DESCRIPTION'] = 'Admin settings for SinergiaCRM';

// SinergiaCRM admin section items (titles and short descriptions)
$mod_strings['LBL_STIC_VALIDATION_ACTIONS_LINK_TITLE'] = 'Validation actions';
$mod_strings['LBL_STIC_VALIDATION_ACTIONS_DESCRIPTION'] = 'Manage validation actions and link them to scheduled jobs.';

$mod_strings['LBL_STIC_VALIDATION_RESULTS_LINK_TITLE'] = 'Validation results';
$mod_strings['LBL_STIC_VALIDATION_RESULTS_DESCRIPTION'] = 'Manage and review the validation actions results.';

$mod_strings['LBL_STIC_CUSTOM_VIEWS_LINK_TITLE'] = 'Custom views';
$mod_strings['LBL_STIC_CUSTOM_VIEWS_DESCRIPTION'] = 'Module views conditional customization.';

$mod_strings['LBL_STIC_MESSAGES_QUEUE_LINK_TITLE'] = 'Phone messages queue';
$mod_strings['LBL_STIC_MESSAGES_QUEUE_DESCRIPTION'] = 'Manage the phone messages queue (SMS).';

$mod_strings['LBL_STIC_SETTINGS_LINK_TITLE'] = 'Settings';
$mod_strings['LBL_STIC_SETTINGS_DESCRIPTION'] = 'Settings management for SinergiaCRM.';

$mod_strings['LBL_STIC_TEST_DATA_LINK_TITLE'] = 'Test data';
$mod_strings['LBL_STIC_TEST_DATA_DESCRIPTION'] = 'Load or delete test data.';

$mod_strings['LBL_STIC_SINERGIADA_LINK_TITLE'] = 'Sinergia Data Analytics';
$mod_strings['LBL_STIC_SINERGIADA_DESCRIPTION'] = 'Rebuild the integration with Sinergia Data Analytics.';
$mod_strings['LBL_STIC_SINERGIADA_MAX_USERS_ERROR'] = 'Non-admin users limit in SinergiaDA exceeded. Maximum allowed: <b>__max_users__</b>. Current value: <b>__enabled_users__</b>. Deactivate the appropiate number of users and try it again.';

$mod_strings['LBL_STIC_MAIN_MENU_LINK_TITLE'] = 'Main menu';
$mod_strings['LBL_STIC_MAIN_MENU_DESCRIPTION'] = 'Set main menu structure and content';

// Test data
$mod_strings['LBL_STIC_TEST_DATA_NOTICE'] = "<strong>Important:</strong> Loaded sample records should not be used to store real data, since they can be deleted in the future.";
$mod_strings['LBL_STIC_TEST_DATA_INSERT_LINK_TITLE'] = 'Load test dataset';
$mod_strings['LBL_STIC_TEST_DATA_INSERT_DESCRIPTION'] = 'Load a sample dataset in order to help in SinergiaCRM learning process. This data might be freely deleted at any time.';
$mod_strings['LBL_STIC_TEST_DATA_INSERT_SUCCESS'] = 'Test dataset succesfully loaded.';
$mod_strings['LBL_STIC_TEST_DATA_INSERT_ERROR'] = 'Errors have occurred while loading the test dataset. Please review the <a target="_blank" href="index.php?action=LogView&module=Configurator&doaction=all&filter=action_insertSticData">log</a>.';
$mod_strings['LBL_STIC_TEST_DATA_REMOVE_LINK_TITLE'] = 'Delete test dataset';
$mod_strings['LBL_STIC_TEST_DATA_REMOVE_DESCRIPTION'] = 'Delete the sample dataset previously loaded.';
$mod_strings['LBL_STIC_TEST_DATA_REMOVE_SUCCESS'] = 'Test dataset succesfully deleted.';
$mod_strings['LBL_STIC_TEST_DATA_REMOVE_ERROR'] = 'Errors have occurred while deleting the test dataset. Please review the <a target="_blank" href="index.php?action=LogView&module=Configurator&doaction=all&filter=action_insertSticData">log</a>.';

// SinergiaDA
$mod_strings['LBL_STIC_RUN_SDA_ACTIONS_LINK_TITLE'] = 'Rebuild now';
$mod_strings['LBL_STIC_RUN_SDA_ACTIONS_DESCRIPTION'] = 'Rebuild and repair the views and other necessary elements for integration with Sinergia Data Analytics. Add new fields if needed.';
$mod_strings['LBL_STIC_RUN_SDA_DEBUG_CHECK_LABEL'] = 'Enable debug mode';
$mod_strings['LBL_STIC_GO_TO_SDA_LINK_TITLE'] = 'Go to Sinergia Data Analytics';
$mod_strings['LBL_STIC_GO_TO_SDA_DESCRIPTION'] = 'Opens the SinergiaDA instance in a new tab.';
$mod_strings['LBL_STIC_RUN_SDA_SUCCESS_MSG'] = 'Rebuild of Sinergia Data Analytics has been successfully completed.';
$mod_strings['LBL_STIC_RUN_SDA_ERROR_MSG'] = 'The following errors have been found in the rebuild of Sinergia Data Analytics. Please contact SinergiaTIC technical support if needed.';

// Advanced main menu
$mod_strings['LBL_STIC_MENU_CONFIGURE_TITLE'] = 'Main menu settings';
$mod_strings['LBL_STIC_MENU_ENABLED_NOT_INCLUDED'] = 'Enabled modules not included in the menu';
$mod_strings['LBL_STIC_MENU_ENABLED_INCLUDED'] = 'Menu configuration';
$mod_strings['LBL_STIC_MENU_SAVE'] = 'Save and apply';
$mod_strings['LBL_STIC_MENU_RESTORE'] = 'Restore';
$mod_strings['LBL_STIC_MENU_RESTORE_CONFIRM'] = 'Restore the default SinergiaCRM menu?';
$mod_strings['LBL_STIC_MENU_INFO'] = 'The main menu contains two types of elements: on the one hand, shortcuts to the different SinergiaCRM modules and, on the other, support nodes that can be used to group modules, link to other websites, etc. The latter are identified by a coloured mark in the lower right corner. To include a module in the main menu it must be <a href="index.php?module=Administration&action=ConfigureTabs" target="_blank">enabled</a>. If it already is, you can drag it from the non-included modules area (right) to the menu node where you want it to appear (left). To reorganise the menu, drag any element to the desired position. Using the right mouse button, you can display the context menu associated with each node, which will allow you to create new nodes (which in the case of support nodes can point to any URL), duplicate them, rename them (only in the case of support nodes) or delete them. Module renaming must be done in <a href="index.php?action=wizard&module=Studio&wizard=StudioWizard&option=RenameTabs">Rename Modules</a>.';
$mod_strings['LBL_STIC_MENU_ICONS'] = 'Show module icons';
$mod_strings['LBL_STIC_MENU_ALL'] = 'Show ALL option';
$mod_strings['LBL_STIC_MENU_COMMAND_CREATE'] = 'Create';
$mod_strings['LBL_STIC_MENU_COMMAND_CREATE_DEFAULT'] = 'New node';
$mod_strings['LBL_STIC_MENU_COMMAND_RENAME'] = 'Rename';
$mod_strings['LBL_STIC_MENU_COMMAND_EDITURL'] = 'Edit URL';
$mod_strings['LBL_STIC_MENU_COMMAND_EDITURL_PROMPT'] = 'Enter the URL';
$mod_strings['LBL_STIC_MENU_COMMAND_EDITURL_PROMPT_VALIDATE'] = 'Please enter a valid URL';
$mod_strings['LBL_STIC_MENU_COMMAND_REMOVE'] = 'Remove';
$mod_strings['LBL_STIC_MENU_COMMAND_DUPLICATE'] = 'Duplicate';
$mod_strings['LBL_STIC_MENU_COMMAND_NEW_MAIN_NODE'] = 'New main node';
$mod_strings['LBL_STIC_MENU_COMMAND_EXPAND'] = 'Expand tree';
$mod_strings['LBL_STIC_MENU_COMMAND_COLLAPSE'] = 'Collapse tree';

// SuiteCRM modified strings
$mod_strings['LBL_CONFIGURE_GROUP_TABS'] = 'Subpanel grouping';
$mod_strings['LBL_CONFIGURE_GROUP_TABS_DESC'] = 'Configure how subpanels are grouped in the detail views';

// Other strings
$mod_strings['LBL_TRACKERS_TITLE'] = 'Tracker';
$mod_strings['LBL_TRACKERS_DESCRIPTION'] = 'Logging of user sessions and record actions.';
$mod_strings['LBL_ADMIN_ACTIONS'] = 'Admin actions';
$mod_strings['ERR_SYS_GEN_PWD_TPL_NOT_SELECTED'] = 'Set the email template that will be sent when the system generates the password of a new user.';

// SinergiaDA configuration
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_SECTION'] = 'SinergiaDA settings';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_GENERAL'] = 'General settings';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_CACHE'] = 'SinergiaDA cache';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_SAVE'] = 'Save settings';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_SAVE_HELP'] = 'Apply general and cache settings for SinergiaDA';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_SAVE_SUCCESS'] = 'Settings saved successfully.';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_SAVE_ERROR'] = 'Error while saving settings. Check the system log for more details.';
$mod_strings['LBL_STIC_SINERGIADA_ENABLED_LABEL'] = 'Enable SinergiaDA';
$mod_strings['LBL_STIC_SINERGIADA_ENABLED_HELP'] = 'Enable or disable SinergiaDA functionality. If disabled, menus and synchronization are not available.';
$mod_strings['LBL_STIC_SINERGIADA_URL_LABEL'] = 'Instance URL';
$mod_strings['LBL_STIC_SINERGIADA_URL_HELP'] = 'URL where the SinergiaDA instance is located. Used for links and synchronization calls. If empty, a standard installation in a SinergiaTIC server is assumed.';
$mod_strings['LBL_STIC_SINERGIADA_SEED_STRING_LABEL'] = 'Encryption seed';
$mod_strings['LBL_STIC_SINERGIADA_SEED_STRING_HELP'] = 'Random string used by SinergiaDA to encrypt values and secure the synchronization call.';
$mod_strings['LBL_STIC_SINERGIADA_PUBLISH_AS_TABLE_LABEL'] = 'Publish data as tables';
$mod_strings['LBL_STIC_SINERGIADA_PUBLISH_AS_TABLE_HELP'] = 'Select the modules to be published as tables in SinergiaDA. Modules not selected will be published as MySQL views.';
$mod_strings['LBL_STIC_SINERGIADA_MAX_USERS_LABEL'] = 'Non-admin users limit';
$mod_strings['LBL_STIC_SINERGIADA_MAX_USERS_HELP'] = 'Maximum number of non-admin users to process. Empty or 0 = no limit.';
$mod_strings['LBL_STIC_SINERGIADA_GROUP_PERMISSIONS_LABEL'] = 'Group permissions';
$mod_strings['LBL_STIC_SINERGIADA_GROUP_PERMISSIONS_HELP'] = 'Sets whether SinergiaDA uses SinergiaCRM security group record access permissions.';
$mod_strings['LBL_STIC_SINERGIADA_AUTO_REBUILD_LABEL'] = 'Auto rebuild';
$mod_strings['LBL_STIC_SINERGIADA_AUTO_REBUILD_HELP'] = 'Automatically rebuilds after deleting a field in Studio or uninstalling a module.';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_ENABLED_LABEL'] = 'Enable cache';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_ENABLED_HELP'] = 'Enable or disable SinergiaDA cache.';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_UNITS_LABEL'] = 'Time unit';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_UNITS_DAYS'] = 'Days';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_UNITS_HOURS'] = 'Hours';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_UNITS_HELP'] = 'Time unit for cache regeneration (days or hours).';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_QUANTITY_LABEL'] = 'Quantity';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_QUANTITY_HELP'] = 'Number of days or hours between cache regenerations.';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_HOURS_LABEL'] = 'Regeneration hour';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_HOURS_HELP'] = 'Cache regeneration hour (HH format, e.g. 04).';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_MINUTES_LABEL'] = 'Regeneration minute';
$mod_strings['LBL_STIC_SINERGIADA_CACHE_MINUTES_HELP'] = 'Cache regeneration minute (MM format, e.g. 30).';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_EXTRA'] = 'Other settings';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_EXTRA_KEY'] = 'New key';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_EXTRA_VALUE'] = 'Value';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_EXTRA_ADD'] = 'Add setting';
$mod_strings['LBL_STIC_SINERGIADA_CONFIG_EXTRA_HELP'] = 'Additional settings in key-value format. Use with caution.';
$mod_strings['LBL_STIC_DA_DEBUG_TITLE'] = 'Debug result';
$mod_strings['LBL_STIC_DA_DEBUG_HIDE'] = 'Hide';
$mod_strings['LBL_STIC_DA_DEBUG_SHOW'] = 'Show';
$mod_strings['LBL_STIC_DA_DEBUG_LOADING'] = 'Rebuilding with debug...';
$mod_strings['LBL_STIC_SINERGIADA_ACTIONS_SECTION'] = 'Actions';

// OAuth authentication
$mod_strings['LBL_OAUTH_AUTHENTICATION_TITLE'] = 'OAuth authentication';
$mod_strings['LBL_OAUTH_AUTH_ENABLE'] = 'Enable OAuth authentication';
$mod_strings['LBL_OAUTH_AUTH_ENABLE_HELP'] = 'When enabling this option users will be able to authenticate using OAuth 2.0, in addition to using a username and password. After enabling it at least one of the external providers must be configured. For more information, see the <a href="https://wiki.sinergiatic.org/index.php?title=Usuarios,_Roles,_Grupos_de_seguridad_y_Registro_de_cambios#Autenticaci%C3%B3n_OAuth" target="_blank">documentation</a>.';

// Authentication Portal
$mod_strings['LBL_STIC_PORTAL_ACTIONS'] = 'Portal actions';
$mod_strings['LBL_STIC_PORTAL_INVITATION_SENT_ONE'] = 'invitation sent successfully';
$mod_strings['LBL_STIC_PORTAL_INVITATION_SENT_MANY'] = 'invitations sent successfully';
$mod_strings['LBL_STIC_PORTAL_RESET_SENT_ONE'] = 'password reset request sent successfully';
$mod_strings['LBL_STIC_PORTAL_RESET_SENT_MANY'] = 'password reset request sent successfully';
$mod_strings['LBL_STIC_PORTAL_ACTION_ERROR_ONE'] = 'record could not be processed:';
$mod_strings['LBL_STIC_PORTAL_ACTION_ERROR_MANY'] = 'records could not be processed:';
$mod_strings['LBL_STIC_PORTAL_CONFIG_LINK_TITLE'] = 'Portal configuration';
$mod_strings['LBL_STIC_PORTAL_CONFIG_DESCRIPTION'] = 'Configure portal authentication, security, branding and email templates';
$mod_strings['LBL_STIC_PORTAL_GENERAL'] = 'General settings';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_POLICIES'] = 'Password policies';
$mod_strings['LBL_STIC_PORTAL_SECURITY'] = 'Security settings';
$mod_strings['LBL_STIC_PORTAL_MAGIC_LINK'] = 'Magic links settings';
$mod_strings['LBL_STIC_PORTAL_EMAIL_TEMPLATES'] = 'Email templates';
$mod_strings['LBL_STIC_PORTAL_NOTIFICATIONS'] = 'Security notifications';
$mod_strings['LBL_STIC_PORTAL_BULK_ACTIONS'] = 'Bulk actions';
$mod_strings['LBL_STIC_PORTAL_LOGIN_AUDIT'] = 'Login audit log';
$mod_strings['LBL_STIC_PORTAL_TITLE'] = 'Portal title';
$mod_strings['LBL_STIC_PORTAL_LOGO'] = 'Portal logo';
$mod_strings['LBL_STIC_PORTAL_LOCKED_IPS'] = 'Locked IPs';
$mod_strings['LBL_STIC_PORTAL_NO_LOCKED_IPS'] = 'No IPs currently locked.';
$mod_strings['LBL_STIC_PORTAL_ACTIONS_TEMPLATE_DEFAULT'] = 'Default (from Portal configuration)';
$mod_strings['LBL_STIC_PORTAL_CURRENT_LOGO'] = 'Current logo';
$mod_strings['LBL_STIC_PORTAL_CURRENT_LOGO_HELP'] = 'The logo currently displayed on the portal login page.';
$mod_strings['LBL_STIC_PORTAL_NO_LOGO'] = 'No custom logo set (using default one).';
$mod_strings['LBL_STIC_PORTAL_LOGO_HELP'] = 'Allowed formats: PNG and JPG. Maximum file size depends on server configuration.';
$mod_strings['LBL_STIC_PORTAL_LOGO_WIDTH'] = 'Logo max width';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_MIN_LENGTH'] = 'Password minimum length';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_HISTORY'] = 'Password history count';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_UPPER'] = 'Password should contain uppercase characters.';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_LOWER'] = 'Password should contain lowercase characters.';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_NUMBER'] = 'Password should contain numbers.';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_SPECIAL'] = 'Password should contain special characters.';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_EXPIRATION'] = 'Password expiration';
$mod_strings['LBL_STIC_PORTAL_MAX_ATTEMPTS'] = 'Max failed attempts';
$mod_strings['LBL_STIC_PORTAL_LOCKOUT_DURATION'] = 'Lockout duration';
$mod_strings['LBL_STIC_PORTAL_REMEMBER_ME'] = '«Remember me» days';
$mod_strings['LBL_STIC_PORTAL_SESSION_TIMEOUT'] = 'Session timeout';
$mod_strings['LBL_STIC_PORTAL_AUDIT_RETENTION'] = 'Audit retention';
$mod_strings['LBL_STIC_PORTAL_CONCURRENT_SESSIONS'] = 'Concurrent sessions';
$mod_strings['LBL_STIC_PORTAL_INVITATION_LIMIT'] = 'Invitation batch limit';
$mod_strings['LBL_STIC_PORTAL_RECORDS'] = 'Records';
$mod_strings['LBL_STIC_PORTAL_MAGIC_ENABLED'] = 'Enable magic link';
$mod_strings['LBL_STIC_PORTAL_MAGIC_EXPIRATION'] = 'Magic link expiration';
$mod_strings['LBL_STIC_PORTAL_CHARACTERS'] = 'Characters';
$mod_strings['LBL_STIC_PORTAL_ATTEMPTS'] = 'Attempts';
$mod_strings['LBL_STIC_PORTAL_MINUTES'] = 'Minutes';
$mod_strings['LBL_STIC_PORTAL_DAYS'] = 'Days';
$mod_strings['LBL_STIC_PORTAL_DISABLED'] = '(0 = disabled)';
$mod_strings['LBL_STIC_PORTAL_NEVER'] = '(0 = never)';
$mod_strings['LBL_STIC_PORTAL_TEMPLATE_CONTACTS'] = 'Portal credentials (Contacts):';
$mod_strings['LBL_STIC_PORTAL_TEMPLATE_ACCOUNTS'] = 'Portal credentials (Accounts):';
$mod_strings['LBL_STIC_PORTAL_TEMPLATE_RESET'] = 'Password reset:';
$mod_strings['LBL_STIC_PORTAL_TEMPLATE_MAGIC'] = 'Magic link:';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_PASSWORD_CHANGED'] = 'Enable password changed notification:';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_NEW_LOGIN'] = 'Enable new login notification:';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_ACCOUNT_LOCKED'] = 'Enable account locked notification:';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_RESET_REQUESTED'] = 'Enable reset requested notification:';
$mod_strings['LBL_STIC_PORTAL_CREATE'] = 'Create';
$mod_strings['LBL_STIC_PORTAL_EDIT'] = 'Edit';
$mod_strings['LBL_STIC_PORTAL_VIEW_LOG'] = 'View log';
$mod_strings['LBL_STIC_PORTAL_CLEAR_LOCKOUTS'] = 'Clear all lockouts';
$mod_strings['LBL_STIC_PORTAL_CLEAR_LOCKOUTS_HELP'] = 'Remove all portal account lockouts at once. Locked accounts are automatically unlocked after the configured lockout duration. Use this to manually unlock all accounts immediately.';
$mod_strings['LBL_STIC_PORTAL_CLEAR_SESSIONS'] = 'Clear all sessions';
$mod_strings['LBL_STIC_PORTAL_CLEAR_SESSIONS_HELP'] = 'Force logout of all active portal sessions. Users will need to log in again.';
$mod_strings['LBL_STIC_PORTAL_CONFIRM_CLEAR_LOCKOUTS'] = 'Are you sure you want to clear all portal lockouts?';
$mod_strings['LBL_STIC_PORTAL_CONFIRM_CLEAR_SESSIONS'] = 'Are you sure you want to clear all portal sessions?';
$mod_strings['LBL_STIC_PORTAL_TITLE_HELP'] = 'Portal name shown on login page and emails.';
$mod_strings['LBL_STIC_PORTAL_USERNAME_FIELD_CONTACTS'] = 'Default portal username (Contacts)';
$mod_strings['LBL_STIC_PORTAL_USERNAME_FIELD_ACCOUNTS'] = 'Default portal username (Accounts)';
$mod_strings['LBL_STIC_PORTAL_USERNAME_FIELD_HELP'] = 'Field used to fill the portal username when an invitation or password reset is sent and the record has no username yet. Defaults to the primary email address.';
$mod_strings['LBL_STIC_PORTAL_USERNAME_FIELD_EMAIL'] = 'Email (primary address)';
$mod_strings['LBL_STIC_PORTAL_LOGO_WIDTH_HELP'] = 'Maximum width in pixels for the logo on the portal login page.';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_MIN_LENGTH_HELP'] = 'Minimum number of characters required for portal passwords.';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_HISTORY_HELP'] = 'Prevent reuse of the last N passwords. Set to 0 to disable.';
$mod_strings['LBL_STIC_PORTAL_PASSWORD_EXPIRATION_HELP'] = 'Number of days before a password expires and must be changed. Set to 0 to disable.';
$mod_strings['LBL_STIC_PORTAL_MAX_ATTEMPTS_HELP'] = 'Number of consecutive failed login attempts before account is locked.';
$mod_strings['LBL_STIC_PORTAL_LOCKOUT_DURATION_HELP'] = 'Number of minutes an account remains locked after exceeding max failed attempts.';
$mod_strings['LBL_STIC_PORTAL_REMEMBER_ME_HELP'] = 'Number of days the «Remember me» cookie remains valid.';
$mod_strings['LBL_STIC_PORTAL_SESSION_TIMEOUT_HELP'] = 'Number of minutes of inactivity before the portal session expires.';
$mod_strings['LBL_STIC_PORTAL_AUDIT_RETENTION_HELP'] = 'Number of days to keep login audit records before purging.';
$mod_strings['LBL_STIC_PORTAL_INVITATION_LIMIT_HELP'] = 'Maximum number of records that can be invited at once from the list view mass action. Prevents timeouts when sending large batches of invitation emails all together.';
$mod_strings['LBL_STIC_PORTAL_MAGIC_ENABLED_HELP'] = 'Allow users to log in via a one-time link sent to their email, without entering a password.';
$mod_strings['LBL_STIC_PORTAL_MAGIC_EXPIRATION_HELP'] = 'Number of minutes the magic link remains valid after being sent.';
$mod_strings['LBL_STIC_PORTAL_LOGIN_AUDIT_HELP'] = 'View login attempts (success and failure) with IP, user agent and timestamp.';

$mod_strings['LBL_STIC_PORTAL_TEMPLATE_CONTACTS_HELP'] = 'Variables available in the template:<ul><li>Any field from the Contacts module, including custom fields created in Studio. For example: $contact_first_name</li><li><b>$portal_app_name</b>: name of the target application (if none is provided, the portal title is used)</li><li><b>$portal_address</b>: URL of the portal/application</li><li><b>$portal_reset_link</b>: link to set or reset the password</li><li><b>$portal_title</b>: portal title</li></ul>';
$mod_strings['LBL_STIC_PORTAL_TEMPLATE_ACCOUNTS_HELP'] = 'Variables available in the template:<ul><li>Any field from the Accounts module, including custom fields created in Studio. For example: $account_name</li><li><b>$portal_app_name</b>: name of the target application (if none is provided, the portal title is used)</li><li><b>$portal_address</b>: URL of the portal/application</li><li><b>$portal_reset_link</b>: link to set or reset the password</li><li><b>$portal_title</b>: portal title</li></ul>';
$mod_strings['LBL_STIC_PORTAL_TEMPLATE_RESET_HELP'] = 'Portal variables:<ul><li><b>$portal_app_name</b>: name of the target application (if none is provided, the portal title is used)</li><li><b>$portal_reset_link</b>: link to set or reset the password</li><li><b>$portal_title</b>: portal title</li></ul>';
$mod_strings['LBL_STIC_PORTAL_ACTION_LIMIT'] = 'Too many records selected: the maximum is %s records per request. Only the first %s will be processed.';
$mod_strings['LBL_STIC_PORTAL_TEMPLATE_MAGIC_HELP'] = 'Portal variables:<ul><li>$portal_magic_link</b>: one-click access link</li><li><b>$portal_title</b>: portal title</li></ul>';
$mod_strings['LBL_STIC_PORTAL_NOTIFICATIONS_HELP'] = 'Security notifications inform portal users via email about important events related to their account. Mark any checkbox to enable a notification and, if desired, select an email template to customize the message. If no template is chosen, the default template will be used. Notifications that are not checked will never be sent.';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_PASSWORD_CHANGED_HELP'] = 'Sent to the user when their portal password is changed. Check the box to enable it and, optionally, choose a custom template. Available variables: <b>$notification_time</b>, <b>$notification_ip</b>, <b>$notification_ua</b>, <b>$notification_event</b>, <b>$portal_title</b>, <b>$contact_full_name</b> / <b>$account_name</b>.';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_NEW_LOGIN_HELP'] = 'Sent to the user each time they log in to the portal, allowing them to monitor their account activity. Check the box to enable it and, optionally, choose a template. Available variables: <b>$notification_time</b>, <b>$notification_ip</b>, <b>$notification_ua</b>, <b>$notification_event</b>, <b>$portal_title</b>, <b>$contact_full_name</b> / <b>$account_name</b>.'; $mod_strings['LBL_STIC_PORTAL_NOTIFY_ACCOUNT_LOCKED_HELP'] = 'Sent to the user when their account is locked due to repeated failed login attempts. The user will not be able to access the account until the lock expires or an administrator unlocks it. Check the box to enable this notification and, optionally, select a template. Available variables: <b>$notification_time</b>, <b>$notification_ip</b>, <b>$notification_ua</b>, <b>$notification_event</b>, <b>$portal_title</b>, <b>$contact_full_name</b> / <b>$account_name</b>.';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_RESET_REQUESTED_HELP'] = 'Sent to the user when a password reset is requested via the "Forgot your password?" link. Check the box to enable this notification and, optionally, select a template. Available variables: <b>$notification_time</b>, <b>$notification_ip</b>, <b>$notification_ua</b>, <b>$notification_event</b>, <b>$portal_title</b>, <b>$contact_full_name</b> / <b>$account_name</b>.';
$mod_strings['LBL_STIC_PORTAL_INVITATION_SUBJECT'] = 'SinergiaCRM authentication portal access';

$mod_strings['LBL_STIC_PORTAL_INVITATION_BODY'] = 'Dear user:<br><br>Your SinergiaCRM authentication portal account has been created.<br><br><strong>You must set your password before you can access the portal.</strong><br><br><a href="$portal_reset_link">Set password</a><br><br>After setting your password, open the application: <a href="$portal_address">$portal_address</a><br>Portal username: $contact_stic_portal_username<br><br>The link to set your password expires in 24 hours. If you were not expecting this email, please ignore it.';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_PWCHG_SUBJECT'] = '$portal_title - Your password was changed';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_PWCHG_BODY'] = 'Your authentication portal password was changed.\n\nDate/time: $notification_time\nIP address: $notification_ip.\n\nPlease contact the portal administration if this was not you.';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_LOGIN_SUBJECT'] = '$portal_title - New login detected';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_LOGIN_BODY'] = 'A new login to the authentication portal was detected at $notification_time.\n\nDate/time: $notification_time\nIP address: $notification_ip.\nBrowser: $notification_ua\n\nPlease contact the portal administration if this was not you.';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_LOCK_SUBJECT'] = '$portal_title - Account locked'; $mod_strings['LBL_STIC_PORTAL_NOTIFY_LOCK_BODY'] = 'Your authentication portal account was locked due to repeated failed login attempts.\n\nDate/time: $notification_time\nIP address: $notification_ip.\n\nPlease wait for the account to be automatically unlocked before trying again or contact the portal administration.';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_RESET_SUBJECT'] = '$portal_title - Password reset requested';
$mod_strings['LBL_STIC_PORTAL_NOTIFY_RESET_BODY'] = 'A reset for your authentication portal password was requested.\n\nDate/time: $notification_time\nIP address: $notification_ip.\n\nIf this was not you, please contact the portal administration.';
$mod_strings['LBL_STIC_PORTAL_BACK_CONFIG'] = 'Back to portal configuration';
$mod_strings['LBL_STIC_PORTAL_AUDIT_DATE'] = 'Date';
$mod_strings['LBL_STIC_PORTAL_AUDIT_USERNAME'] = 'Username';
$mod_strings['LBL_STIC_PORTAL_AUDIT_TYPE'] = 'Type';
$mod_strings['LBL_STIC_PORTAL_AUDIT_IP'] = 'IP address';
$mod_strings['LBL_STIC_PORTAL_AUDIT_RESULT'] = 'Result';
$mod_strings['LBL_STIC_PORTAL_AUDIT_REASON_METHOD'] = 'Reason / Method';
$mod_strings['LBL_STIC_PORTAL_AUDIT_USER_AGENT'] = 'User agent';
$mod_strings['LBL_STIC_PORTAL_AUDIT_NO_RECORDS'] = 'No records found';
$mod_strings['LBL_STIC_PORTAL_AUDIT_RESULT_SUCCESS'] = 'Success';
$mod_strings['LBL_STIC_PORTAL_AUDIT_RESULT_FAILURE'] = 'Failure';
$mod_strings['LBL_STIC_PORTAL_AUDIT_TYPE_CONTACT'] = 'Contact';
$mod_strings['LBL_STIC_PORTAL_AUDIT_TYPE_ACCOUNT'] = 'Account';
$mod_strings['LBL_STIC_PORTAL_AUDIT_TYPE_RESET_SENT'] = 'Password reset';
$mod_strings['LBL_STIC_PORTAL_AUDIT_REASON_INVALID_CREDENTIALS'] = 'Invalid credentials';
$mod_strings['LBL_STIC_PORTAL_AUDIT_REASON_NOT_FOUND'] = 'User not found';
$mod_strings['LBL_STIC_PORTAL_AUDIT_REASON_LOCKED_OUT'] = 'Account locked out';
$mod_strings['LBL_STIC_PORTAL_AUDIT_REASON_IP_LOCKED'] = 'IP locked out';
$mod_strings['LBL_STIC_PORTAL_AUDIT_METHOD_PASSWORD'] = 'Password';
$mod_strings['LBL_STIC_PORTAL_AUDIT_METHOD_INVITATION'] = 'Invitation';
$mod_strings['LBL_STIC_PORTAL_AUDIT_METHOD_MAGIC_LINK'] = 'Magic link';
$mod_strings['LBL_STIC_PORTAL_AUDIT_METHOD_ADMIN_RESET'] = 'Admin reset';

// ── Portal UI labels and messages ────────────────────────────────────
// Language-independent keys; anonymous portal pages render using the
// instance default language. These must live in this tracked Extension
// source (NOT in the auto-generated custom/modules/.../Ext/Language
// .lang.ext.php files, which SticUpdate/SticRefresh regenerate).
$mod_strings['LBL_PORTAL_UI_PASSWORD'] = 'Password';
$mod_strings['LBL_PORTAL_UI_MAGIC_LINK'] = 'Magic link';
$mod_strings['LBL_PORTAL_UI_USERNAME'] = 'Username';
$mod_strings['LBL_PORTAL_UI_REMEMBER_ME'] = 'Remember me';
$mod_strings['LBL_PORTAL_UI_SIGN_IN'] = 'Sign in';
$mod_strings['LBL_PORTAL_UI_SEND_MAGIC'] = 'Send magic link';
$mod_strings['LBL_PORTAL_UI_FORGOT'] = 'Forgot your password?';
$mod_strings['LBL_PORTAL_UI_AUTHORIZE'] = 'You are signing in to authorize:';
$mod_strings['LBL_PORTAL_UI_SHOW_PASSWORD'] = 'Show password';
$mod_strings['LBL_PORTAL_UI_HIDE_PASSWORD'] = 'Hide password';
$mod_strings['LBL_PORTAL_UI_RESET_PASSWORD'] = 'Reset password';
$mod_strings['LBL_PORTAL_UI_SEND_RESET'] = 'Send reset link';
$mod_strings['LBL_PORTAL_UI_BACK_LOGIN'] = 'Back to login';
$mod_strings['LBL_PORTAL_UI_LOG_IN'] = 'Log in';
$mod_strings['LBL_PORTAL_UI_NEW_PASSWORD'] = 'New password';
$mod_strings['LBL_PORTAL_UI_SET_NEW_PASSWORD'] = 'Set new password';
$mod_strings['LBL_PORTAL_UI_CONFIRM_PASSWORD'] = 'Confirm password';
$mod_strings['LBL_PORTAL_UI_CURRENT_PASSWORD'] = 'Current password';
$mod_strings['LBL_PORTAL_UI_CONFIRM_NEW_PASSWORD'] = 'Confirm new password';
$mod_strings['LBL_PORTAL_UI_CHANGE_PASSWORD'] = 'Change password';
$mod_strings['LBL_PORTAL_UI_BACK_PORTAL'] = 'Back to portal';
$mod_strings['LBL_PORTAL_UI_LOGOUT'] = 'Logout';
$mod_strings['LBL_PORTAL_UI_MAGIC_CONFIRM'] = 'Click the button below to complete your login.';
$mod_strings['LBL_PORTAL_UI_PASSWORD_SUCCESS'] = 'Password changed successfully.';
$mod_strings['LBL_PORTAL_MSG_INVALID_OAUTH'] = 'Invalid OAuth client or redirect URI.';
$mod_strings['LBL_PORTAL_MSG_INVALID_CREDENTIALS'] = 'Invalid credentials.';
$mod_strings['LBL_PORTAL_MSG_INVALID_REQUEST'] = 'Invalid request. Please try again.';
$mod_strings['LBL_PORTAL_MSG_LOCKED_NOTIFY'] = 'Too many failed attempts. If the account exists and exceeded the limit, an email has been sent with instructions.';
$mod_strings['LBL_PORTAL_MSG_LOCKED'] = 'Too many failed attempts. If the attempt limit has been exceeded, your account will have been locked. You will receive an email with information regarding this.';
$mod_strings['LBL_PORTAL_MSG_INVALID_LINK'] = 'Invalid or expired link. Please request a new one.';
$mod_strings['LBL_PORTAL_MSG_SESSION_EXPIRED'] = 'Session expired. Please log in again.';
$mod_strings['LBL_PORTAL_MSG_LOGGED_IN'] = 'You are now logged in.';
$mod_strings['LBL_PORTAL_MSG_PASSWORD_CHANGED_LOGIN'] = 'Your password has been changed. Please sign in with your new password.';
$mod_strings['LBL_PORTAL_MSG_MAGIC_SENT'] = 'If the account exists, a magic link has been sent to your email.';
$mod_strings['LBL_PORTAL_MSG_RESET_SENT'] = 'If the account exists, a reset link has been sent to your email.';
$mod_strings['LBL_PORTAL_MSG_RESET_INVALID'] = 'The password reset link is invalid. Please request a new one.';
$mod_strings['LBL_PORTAL_MSG_RESET_EXPIRED'] = 'The password reset link has expired. Please request a new one.';
$mod_strings['LBL_PORTAL_MSG_RESET_USED'] = 'The password reset link has already been used. Please request a new one.';
$mod_strings['LBL_PORTAL_MSG_PASSWORDS_MISMATCH'] = 'Passwords do not match.';
$mod_strings['LBL_PORTAL_MSG_PASSWORD_SUCCESS'] = 'Password changed successfully.';
$mod_strings['LBL_PORTAL_MSG_POLICY_UPPER'] = 'At least one uppercase letter is required.';
$mod_strings['LBL_PORTAL_MSG_POLICY_LOWER'] = 'At least one lowercase letter is required.';
$mod_strings['LBL_PORTAL_MSG_POLICY_NUMBER'] = 'At least one number is required.';
$mod_strings['LBL_PORTAL_MSG_POLICY_SPECIAL'] = 'At least one special character is required.';
$mod_strings['LBL_PORTAL_MSG_POLICY_MINLEN'] = 'Minimum length is %s characters.';
$mod_strings['LBL_PORTAL_MSG_POLICY_MAXLEN'] = 'Maximum length is 72 characters.';
$mod_strings['LBL_PORTAL_MSG_CURRENT_PASSWORD_WRONG'] = 'Current password is incorrect.';
$mod_strings['LBL_PORTAL_MSG_ACCOUNT_LOCKED_RETRY'] = 'Account locked. Try again in %s minutes.';
$mod_strings['LBL_PORTAL_MSG_IP_LOCKED'] = 'Too many attempts. Try again later.';
$mod_strings['LBL_PORTAL_ERR_RECORD_NOT_FOUND'] = 'record not found';
$mod_strings['LBL_PORTAL_ERR_NO_EMAIL_AVAILABLE'] = 'no email address available';
$mod_strings['LBL_PORTAL_ERR_NO_EMAIL'] = 'no email address';
$mod_strings['LBL_PORTAL_ERR_EMAIL_FAILED'] = 'email failed';
$mod_strings['LBL_PORTAL_UI_HELP_MIN'] = 'Minimum %s characters.';
$mod_strings['LBL_PORTAL_UI_REQ_UPPER'] = 'Must contain an uppercase letter.';
$mod_strings['LBL_PORTAL_UI_REQ_LOWER'] = 'Must contain a lowercase letter.';
$mod_strings['LBL_PORTAL_UI_REQ_NUMBER'] = 'Must contain a number.';
$mod_strings['LBL_PORTAL_UI_REQ_SPECIAL'] = 'Must contain a special character.';
$mod_strings['LBL_PORTAL_MSG_PASSWORD_REUSED'] = 'This password was used recently. Please choose a different one.';
$mod_strings['LBL_PORTAL_MSG_SAVE_ERROR'] = 'The change could not be saved. Please try again.';
$mod_strings['LBL_PORTAL_ERR_TEMPLATE_NOACCESS'] = 'no access to the selected email template';
