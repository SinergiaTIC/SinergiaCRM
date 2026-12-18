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
require_once 'SticInclude/Portal/ActionsUtils.php';


// Start session if not already started in case this is called directly (e.g., from a reset link email) rather than via Reset.php
if (session_status() === PHP_SESSION_NONE) session_start();

$token       = $_GET['token'] ?? '';
$id          = $_GET['id'] ?? '';
$redirectUri = SticPortalActionsUtils::validateRedirectUri($_REQUEST['redirect_uri'] ?? '');
$clientId    = trim((string) ($_REQUEST['client_id'] ?? ''));
$result      = SticPortalAuthUtils::validateResetToken($token, $id);

if (!$result) {
    // Distinguish why the token is invalid
    global $db;
    $errorType = 'invalid';
    $idQ = $db->quoted($id);
    $row = $db->fetchByAssoc($db->query("SELECT stic_portal_reset_token, stic_portal_reset_expires FROM contacts WHERE id=$idQ"));
    if (!$row) {
        $row = $db->fetchByAssoc($db->query("SELECT stic_portal_reset_token, stic_portal_reset_expires FROM accounts WHERE id=$idQ"));
    }
    if ($row) {
        $storedHash = $row['stic_portal_reset_token'] ?? '';
        $expires = $row['stic_portal_reset_expires'] ?? '';
        if ($storedHash === '') {
            $errorType = 'used'; // token already consumed
        } elseif (!empty($expires) && strtotime($expires) < time()) {
            $errorType = 'expired'; // token expired
        }
    }
    $loc = 'index.php?entryPoint=sticPortalReset&error=' . $errorType;
    if ($redirectUri) $loc .= '&redirect_uri=' . urlencode($redirectUri);
    header('Location: ' . $loc);
    exit;
}

$bean    = $result['bean'];
$error   = '';
$success = false;
global $db;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST['csrf_token']) || empty($_SESSION['portal_csrf_token']) || !hash_equals((string)$_SESSION['portal_csrf_token'], (string)$_POST['csrf_token'])) {
        $error = $portalLang['LBL_PORTAL_MSG_INVALID_REQUEST'];
    } elseif (!empty($_POST['reset_hp'])) {
        $error = $portalLang['LBL_PORTAL_MSG_INVALID_REQUEST'];
    } else {
        $redirectUri = SticPortalActionsUtils::validateRedirectUri($_POST['redirect_uri'] ?? $redirectUri);
        $newPassword = $_POST['new_password'] ?? '';
        $confirm     = $_POST['confirm_password'] ?? '';
        if ($newPassword !== $confirm) {
            $error = $portalLang['LBL_PORTAL_MSG_PASSWORDS_MISMATCH'];
        } else {
            $violations = SticPortalAuthUtils::validatePasswordPolicy($newPassword);
            if (!empty($violations)) {
                // One requirement per line (see .msg { white-space: pre-line })
                $error = implode("\n", $violations);
            } elseif (SticPortalAuthUtils::isPasswordInHistory($bean, $newPassword)) {
                // validate BEFORE consuming the token, otherwise
                // a rejected password burns the link without changing anything.
                $error = $portalLang['LBL_PORTAL_MSG_PASSWORD_REUSED'];
            } else {
                // Atomic single-use consumption of the reset token:
                // consume it only now, when a validated POST is about to change
                // the password. Displaying the form (GET) or a failed validation
                // (mismatch/policy) must NOT burn the link, or the subsequent
                // POST would always fail with "link already used"; the atomic
                // UPDATE here still guarantees concurrent requests cannot reuse it.
                $upd = $db->query("UPDATE " . ($bean->module_dir === 'Accounts' ? 'accounts' : 'contacts') . " SET stic_portal_reset_token = '' WHERE id = " . $db->quoted($bean->id) . " AND stic_portal_reset_token = " . $db->quoted(hash('sha256', $token)));
                $affected = $db->getAffectedRowCount($upd);
                $GLOBALS['log']->debug('ResetConfirm: atomic consumption affected=' . $affected);
                if ($affected !== 1) {
                    header('Location: index.php?entryPoint=sticPortalReset&error=invalid'); exit;
                }
                // Set hashed_c directly with plaintext — processBeforeSave validates policy, checks history, and hashes
                $bean->stic_portal_hashed = $newPassword;
                $bean->stic_portal_force_pw_change = 0;
                $bean->stic_portal_reset_token = '';
                $bean->stic_portal_reset_expires = '';
                $bean->stic_portal_failed_attempts = 0;
                $bean->stic_portal_locked_until = '';
                $GLOBALS['log']->debug("ResetConfirm: about to save (single), new password length=" . strlen($newPassword));
                try {
                    $bean->save();
                } catch (RuntimeException $e) {
                    // a before_save rejection must surface as a
                    // readable error, never as a fatal in a public entry point.
                    $GLOBALS['log']->error('ResetConfirm: save rejected: ' . $e->getMessage());
                    $error = $portalLang['LBL_PORTAL_MSG_SAVE_ERROR'];
                    $success = false;
                }
                if (empty($error)) {
                $GLOBALS['log']->info('ResetConfirm: save done, stored hash length=' . strlen($bean->stic_portal_hashed ?? ''));
                SticPortalAuthUtils::sendSecurityNotification($bean, 'password_changed');
                // Audit: password changed through the portal reset link.
                // Prefer the client_id carried by the link (validated against the
                // redirect_uri): several apps may share the same callback URL.
                // Older links only carry redirect_uri: resolve the app from it.
                $auditClient = null;
                if ($clientId !== '' && $redirectUri !== '') {
                    $candidate = BeanFactory::getBean('OAuth2Clients', $clientId);
                    if ($candidate && $candidate->id && $candidate->deleted != 1
                        && $candidate->allowed_grant_type === 'portal_authorization_code'
                        && (string) ($candidate->redirect_url ?? '') === $redirectUri) {
                        $auditClient = $candidate;
                    }
                }
                if ($auditClient === null) {
                    $auditClient = SticPortalActionsUtils::getPortalClientByRedirectUri($redirectUri);
                }
                SticPortalAuthUtils::recordLoginAudit($bean, $bean->module_name, $bean->stic_portal_username,
                    $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', true, null, 'required_pwd_change',
                    $auditClient ? (string) $auditClient->id : '', $auditClient ? (string) $auditClient->name : '');
                $success = true;
                }
            }
        }
    }
}

if (empty($_SESSION['portal_csrf_token'])) $_SESSION['portal_csrf_token'] = bin2hex(random_bytes(32));
$csrfToken = $_SESSION['portal_csrf_token'];

$ss = new Sugar_Smarty();
$ss->assign('ERROR', $error);
$ss->assign('SUCCESS', $success);
$ss->assign('MOD', $portalLang); // STIC-Custom 20261209 AAM - portal UI labels from language files
$ss->assign('REDIRECT_URI', $redirectUri);
// Append reset=ok without breaking a redirect_uri that already has a query
$ss->assign('RESET_OK_SUFFIX', (strpos((string)$redirectUri, '?') === false) ? '?reset=ok' : '&reset=ok');
$ss->assign('CSRF_TOKEN', $csrfToken);
$ss->assign('PW_POLICY_HELP', SticPortalAuthUtils::getPasswordPolicyHelpText($portalLang));
$ss->assign('PW_REQUIRE_UPPER', SticPortalConfigUtils::get('PORTAL_PASSWORD_REQUIRE_UPPER', '0'));
$ss->assign('PW_REQUIRE_LOWER', SticPortalConfigUtils::get('PORTAL_PASSWORD_REQUIRE_LOWER', '0'));
$ss->assign('PW_REQUIRE_NUMBER', SticPortalConfigUtils::get('PORTAL_PASSWORD_REQUIRE_NUMBER', '0'));
$ss->assign('PW_REQUIRE_SPECIAL', SticPortalConfigUtils::get('PORTAL_PASSWORD_REQUIRE_SPECIAL', '0'));
$ss->assign('LANG', SticPortalConfigUtils::getHtmlLang()); 
$ss->assign('CSS_LINK', SticPortalConfigUtils::getPortalCssLink());
$ss->display('custom/themes/SuiteP/tpls/SticPortalResetConfirm.tpl');
