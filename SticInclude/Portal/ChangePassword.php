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

// Portal pages use the current language (instance default for anonymous visitors)
$portalLang = return_module_language($GLOBALS['current_language'], 'Administration');

require_once 'SticInclude/Portal/AuthUtils.php';
require_once 'SticInclude/Portal/ConfigUtils.php';
require_once 'SticInclude/Portal/OAuthRepository.php';

session_start();
$bean = SticPortalAuthUtils::validatePortalSession();

if (!$bean) {
    header('Location: index.php?entryPoint=sticPortalLogin&error=session_expired');
    exit;
}

$error   = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST['csrf_token']) || empty($_SESSION['portal_csrf_token']) || !hash_equals((string)$_SESSION['portal_csrf_token'], (string)$_POST['csrf_token'])) {
        $error = $portalLang['LBL_PORTAL_MSG_INVALID_REQUEST'];
    } else {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        // Whether this change was mandatory (forced/expired) is known only
        // before the save clears the flag: it drives the audit value.
        $wasForced = !empty($bean->stic_portal_force_pw_change) || SticPortalAuthUtils::isPasswordExpired($bean);
        $changeResult = SticPortalAuthUtils::changePassword($bean, $current, $new, $confirm, $_SERVER['REMOTE_ADDR'] ?? '');
        if ($changeResult['success']) {
            // The pending OAuth context (if the login started an authorization)
            // is read before the session is destroyed, so the audit row can
            // name the app and the flow can be continued below.
            $type = ($bean->module_name === 'Accounts') ? 'Account' : 'Contact';
            $pending = $_SESSION['portal_pending_oauth'] ?? null;
            $auditClientName = '';
            if ($pending && !empty($pending['client_id'])) {
                $auditClient = BeanFactory::getBean('OAuth2Clients', $pending['client_id']);
                if ($auditClient && $auditClient->id && $auditClient->deleted != 1) {
                    $auditClientName = (string) $auditClient->name;
                }
            }
            // Audit: password changed by the user after login (force change / expired)
            SticPortalAuthUtils::recordLoginAudit($bean, $bean->module_name, $bean->stic_portal_username,
                $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', true, null, $wasForced ? 'required_pwd_change' : 'optional_pwd_reset',
                $auditClientName !== '' ? (string) $pending['client_id'] : '', $auditClientName);
            SticPortalAuthUtils::destroyPortalSession();
            if ($pending && !empty($pending['client_id']) && !empty($pending['redirect_uri'])) {
                $client = BeanFactory::getBean('OAuth2Clients', $pending['client_id']);
                $pendingValid = $client && $client->id && $client->deleted != 1
                    && $client->allowed_grant_type === 'portal_authorization_code'
                    && $client->redirect_url === $pending['redirect_uri'];
                // Same PKCE policy as the login page: a public client must have
                // authorized with an S256 challenge, so the stored pending
                // context must carry it through to the code emission.
                if ($pendingValid && empty($client->secret) && empty($pending['code_challenge'])) {
                    $pendingValid = false;
                }
                if ($pendingValid) {
                    SticPortalAuthCodeGenerator::generateAndRedirect($bean->id, $type, $pending['client_id'], $pending['redirect_uri'], $pending['state'] ?? '', $pending['code_challenge'] ?? '', $pending['code_challenge_method'] ?? 'S256');
                }
            }
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            header('Location: index.php?entryPoint=sticPortalLogin&info=password_changed');
            exit;
        } else {
            $error = $changeResult['error'];
        }
    }
}

if (empty($_SESSION['portal_csrf_token'])) $_SESSION['portal_csrf_token'] = bin2hex(random_bytes(32));
$csrfToken = $_SESSION['portal_csrf_token'];

$ss = new Sugar_Smarty();
$ss->assign('ERROR', $error);
$ss->assign('SUCCESS', $success);
$ss->assign('MOD', $portalLang); // STIC-Custom 20261209 AAM - portal UI labels from language files
$ss->assign('CSRF_TOKEN', $csrfToken);
$ss->assign('PW_POLICY_HELP', SticPortalAuthUtils::getPasswordPolicyHelpText($portalLang));
$ss->assign('PW_REQUIRE_UPPER', SticPortalConfigUtils::get('PORTAL_PASSWORD_REQUIRE_UPPER', '0'));
$ss->assign('PW_REQUIRE_LOWER', SticPortalConfigUtils::get('PORTAL_PASSWORD_REQUIRE_LOWER', '0'));
$ss->assign('PW_REQUIRE_NUMBER', SticPortalConfigUtils::get('PORTAL_PASSWORD_REQUIRE_NUMBER', '0'));
$ss->assign('PW_REQUIRE_SPECIAL', SticPortalConfigUtils::get('PORTAL_PASSWORD_REQUIRE_SPECIAL', '0'));
$ss->assign('LANG', SticPortalConfigUtils::getHtmlLang()); // Accessibility: correct lang for screen readers
$ss->assign('CSS_LINK', SticPortalConfigUtils::getPortalCssLink());
$ss->display('custom/themes/SuiteP/tpls/SticPortalChangePassword.tpl');
