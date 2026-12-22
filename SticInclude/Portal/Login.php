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
$message = ''; $error = ''; $mode = 'password';
$oauthClientId = $_GET['client_id'] ?? $_POST['client_id'] ?? '';
$oauthRedirectUri = $_GET['redirect_uri'] ?? $_POST['redirect_uri'] ?? '';
$oauthState = $_GET['state'] ?? $_POST['state'] ?? '';
// PKCE
$oauthCodeChallenge = $_GET['code_challenge'] ?? $_POST['code_challenge'] ?? '';
$oauthCodeChallengeMethod = $_GET['code_challenge_method'] ?? $_POST['code_challenge_method'] ?? 'S256';
// PKCE: only S256 is honored; 'plain' is never stored
// so an authorize attempt with it will not match at exchange time.
if ($oauthCodeChallengeMethod !== 'S256') $oauthCodeChallengeMethod = 'S256';
if (empty($oauthCodeChallenge)) $oauthCodeChallengeMethod = '';
$oauthClientName = '';
$isOAuth = !empty($oauthClientId) && !empty($oauthRedirectUri);

if ($isOAuth) {
    $oauthClient = \BeanFactory::getBean('OAuth2Clients', $oauthClientId);
    $registeredUrl = $oauthClient->redirect_url ?? '';
    $validClient = $oauthClient && $oauthClient->id
        && $oauthClient->deleted != 1
        && $oauthClient->allowed_grant_type === 'portal_authorization_code'
        && !empty($registeredUrl) && $oauthRedirectUri === $registeredUrl;
    // (RFC 8252/BCP 213): public clients (no stored secret) MUST
    // present a PKCE S256 challenge; intercepted codes would otherwise be
    // redeemable by anyone.
    if ($validClient && empty($oauthClient->secret) && $oauthCodeChallenge === '') {
        $validClient = false;
    }
    if (!$validClient) {
        $error = $portalLang['LBL_PORTAL_MSG_INVALID_OAUTH']; $isOAuth = false;
    } else {
        // Show the human-readable client name on the consent notice (fall back to the raw id)
        $oauthClientName = $oauthClient->name ?: $oauthClientId;
    }
}

// Honeypot: hidden field that bots auto-fill. Humans can't see it.
// Note: Bot UA blacklist intentionally NOT implemented — OAuth authorization
// endpoints must accept all legitimate clients regardless of User-Agent.
// Brute-force is handled by per-credential lockout, IP lockout, and CSRF.

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_POST['portal_hp'])) {
        $error = $portalLang['LBL_PORTAL_MSG_INVALID_CREDENTIALS'];
    } elseif (empty($_POST['csrf_token']) || empty($_SESSION['portal_csrf_token']) || !hash_equals((string)$_SESSION['portal_csrf_token'], (string)$_POST['csrf_token'])) {
        $error = $portalLang['LBL_PORTAL_MSG_INVALID_REQUEST'];
    } else {
        $username = $_POST['username'] ?? '';
        $mode = $_POST['portal_mode'] ?? 'password';
        if ($mode === 'magic_link' && SticPortalConfigUtils::get('PORTAL_MAGIC_LINK_ENABLED','0') === '1') {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '';
            if (SticPortalAuthUtils::isMagicLinkRateLimited($username,'username') || SticPortalAuthUtils::isMagicLinkRateLimited($ip,'ip')) {
                // Same message as a real send (no account enumeration), but the
                // log must tell both cases apart when diagnosing "no email".
                $GLOBALS['log']->info("sticPortalLogin - Magic link request throttled (1/min per user, 5/h per IP): $username ($ip)");
                $message = $portalLang['LBL_PORTAL_MSG_MAGIC_SENT'];
            } else {
                $result = SticPortalAuthUtils::getPortalUserByUsername($username);
                if ($result) {
                    SticPortalAuthUtils::generateMagicLinkToken($result['bean'], $isOAuth ? $oauthClientId : '', $isOAuth ? $oauthRedirectUri : '', $isOAuth ? $oauthState : '', $isOAuth ? $oauthCodeChallenge : '');
                    // Audit: magic link requested from the portal login form,
                    // including the OAuth app it was requested from (if any)
                    SticPortalAuthUtils::recordLoginAudit($result['bean'], $result['type'], $result['bean']->stic_portal_username,
                        $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', true, null, 'magic_link_request',
                        $isOAuth ? $oauthClientId : '', $isOAuth ? $oauthClientName : '');
                }
                $message = $portalLang['LBL_PORTAL_MSG_MAGIC_SENT'];
            }
        } else {
            $password = $_POST['password'] ?? '';
            $remember = !empty($_POST['remember']);
            $ip = $_SERVER['REMOTE_ADDR'] ?? '';
            $auth = SticPortalAuthUtils::authenticate($username, $password, $remember, $ip, $isOAuth ? $oauthClientId : '', $isOAuth ? $oauthClientName : '');
            if ($auth['success']) {
                $mustChange = $auth['must_change_password'];
                if ($mustChange) {
                    if ($isOAuth) $_SESSION['portal_pending_oauth'] = array('client_id' => $oauthClientId, 'redirect_uri' => $oauthRedirectUri, 'state' => $oauthState, 'code_challenge' => $oauthCodeChallenge, 'code_challenge_method' => 'S256');
                    $redirect = 'index.php?entryPoint=sticPortalChangePassword';
                } else {
                    if ($isOAuth) SticPortalAuthCodeGenerator::generateAndRedirect($auth['bean']->id, $auth['type'], $oauthClientId, $oauthRedirectUri, $oauthState, $oauthCodeChallenge, $oauthCodeChallengeMethod);
                    $redirect = SticPortalConfigUtils::getPortalUrl() . '/index.php';
                }
                header('Location: ' . $redirect); exit;
            }
            if ($auth['error_code'] === 'locked' || $auth['error_code'] === 'ip_locked') {
                $notifyEnabled = SticPortalConfigUtils::get('PORTAL_NOTIFY_ACCOUNT_LOCKED', '0') === '1';
                $error = $notifyEnabled
                    ? $portalLang['LBL_PORTAL_MSG_LOCKED_NOTIFY']
                    : $portalLang['LBL_PORTAL_MSG_LOCKED'];
            } else {
                $error = $portalLang['LBL_PORTAL_MSG_INVALID_CREDENTIALS'];
            }
        }
    }
}

if (empty($_SESSION['portal_csrf_token'])) $_SESSION['portal_csrf_token'] = bin2hex(random_bytes(32));
$csrfToken = $_SESSION['portal_csrf_token'];
if (isset($_GET['error']) && $_GET['error'] === 'invalid_link') $error = $portalLang['LBL_PORTAL_MSG_INVALID_LINK'];
if (isset($_GET['error']) && $_GET['error'] === 'session_expired') $error = $portalLang['LBL_PORTAL_MSG_SESSION_EXPIRED'];
if (isset($_GET['logged_in'])) $message = $portalLang['LBL_PORTAL_MSG_LOGGED_IN'];
if (isset($_GET['info']) && $_GET['info'] === 'password_changed') $message = $portalLang['LBL_PORTAL_MSG_PASSWORD_CHANGED_LOGIN'];

$sessionBean = SticPortalAuthUtils::validatePortalSession();
$loggedIn = $sessionBean !== null;

// Remember-me auto-login: if not logged in and a valid remember cookie exists,
// restore the portal session and redirect to the portal home.
if (!$loggedIn && $_SERVER['REQUEST_METHOD'] !== 'POST' && !empty($_COOKIE['portal_remember'])) {
    $remembered = SticPortalAuthUtils::validateRememberToken($_COOKIE['portal_remember']);
    if ($remembered) {
        SticPortalAuthUtils::recordLoginAudit($remembered['bean'], $remembered['type'], $remembered['bean']->stic_portal_username, $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', true, null, 'remember_login',
            $isOAuth ? $oauthClientId : '', $isOAuth ? $oauthClientName : '');
        SticPortalAuthUtils::createPortalSession($remembered['bean'], $remembered['type']);
        $mustChange = ($remembered['bean']->stic_portal_force_pw_change || SticPortalAuthUtils::isPasswordExpired($remembered['bean']));
        if ($mustChange) {
            if ($isOAuth) $_SESSION['portal_pending_oauth'] = array('client_id' => $oauthClientId, 'redirect_uri' => $oauthRedirectUri, 'state' => $oauthState, 'code_challenge' => $oauthCodeChallenge, 'code_challenge_method' => 'S256');
            header('Location: index.php?entryPoint=sticPortalChangePassword'); exit;
        }
        // Cached credentials (remember-me) continue an OAuth authorization with
        // the authorization code instead of sending the user to the portal home,
        // so returning popup users skip the login form entirely.
        if ($isOAuth) SticPortalAuthCodeGenerator::generateAndRedirect($remembered['bean']->id, $remembered['type'], $oauthClientId, $oauthRedirectUri, $oauthState, $oauthCodeChallenge, $oauthCodeChallengeMethod);
        // The portal home is always the instance site_url (no PORTAL_HOME_URL setting)
        $redirect = SticPortalConfigUtils::getPortalUrl() . '/index.php';
        header('Location: ' . $redirect);
        exit;
    }
}

// Active portal session + valid OAuth client: the user is already
// authenticated (e.g. the app opened the login popup again), so skip the login
// form and continue the authorization flow directly.
if ($loggedIn && $_SERVER['REQUEST_METHOD'] !== 'POST' && $isOAuth) {
    $mustChange = ($sessionBean->stic_portal_force_pw_change || SticPortalAuthUtils::isPasswordExpired($sessionBean));
    if ($mustChange) {
        $_SESSION['portal_pending_oauth'] = array('client_id' => $oauthClientId, 'redirect_uri' => $oauthRedirectUri, 'state' => $oauthState, 'code_challenge' => $oauthCodeChallenge, 'code_challenge_method' => 'S256');
        header('Location: index.php?entryPoint=sticPortalChangePassword'); exit;
    }
    $sessionType = $_SESSION['portal_user_type'] ?? (($sessionBean->module_dir === 'Accounts') ? 'Account' : 'Contact');
    SticPortalAuthCodeGenerator::generateAndRedirect($sessionBean->id, $sessionType, $oauthClientId, $oauthRedirectUri, $oauthState, $oauthCodeChallenge, $oauthCodeChallengeMethod);
}

$ss = new Sugar_Smarty();
$ss->assign('TITLE', SticPortalConfigUtils::get('PORTAL_TITLE', 'SinergiaCRM Portal'));
$ss->assign('LOGO_URL', SticPortalConfigUtils::getLogoUrl());
$ss->assign('LOGO_WIDTH', SticPortalConfigUtils::get('PORTAL_LOGO_WIDTH', '212'));
$ss->assign('MAGIC_ENABLED', SticPortalConfigUtils::get('PORTAL_MAGIC_LINK_ENABLED', '0'));
$ss->assign('ERROR', $error); $ss->assign('MESSAGE', $message);
$ss->assign('MOD', $portalLang); // STIC-Custom 20261209 AAM - portal UI labels from language files
$ss->assign('MODE', $mode); $ss->assign('CSRF_TOKEN', $csrfToken);
$ss->assign('OAUTH_CLIENT_ID', $oauthClientId); $ss->assign('OAUTH_REDIRECT_URI', $oauthRedirectUri);
$ss->assign('OAUTH_CLIENT_NAME', $oauthClientName);
$ss->assign('OAUTH_STATE', $oauthState); $ss->assign('IS_OAUTH', $isOAuth);
$ss->assign('LOGGED_IN', $loggedIn);
$ss->assign('LANG', SticPortalConfigUtils::getHtmlLang()); 
$ss->assign('CSS_LINK', SticPortalConfigUtils::getPortalCssLink());
$ss->display('custom/themes/SuiteP/tpls/SticPortalLogin.tpl');
