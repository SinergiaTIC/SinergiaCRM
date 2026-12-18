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

// Portal pages use the current language (instance default for anonymous visitors)
$portalLang = return_module_language($GLOBALS['current_language'], 'Administration');

require_once 'SticInclude/Portal/AuthUtils.php';
require_once 'SticInclude/Portal/ConfigUtils.php';
require_once 'SticInclude/Portal/OAuthRepository.php';

$token = $_REQUEST['token'] ?? '';
$id    = $_REQUEST['id'] ?? '';
// OAuth context embedded in the link when it was requested from an app
$oauthClientId     = $_REQUEST['client_id'] ?? '';
$oauthRedirectUri  = $_REQUEST['redirect_uri'] ?? '';
$oauthState        = $_REQUEST['state'] ?? '';
$oauthCodeChallenge = $_REQUEST['code_challenge'] ?? '';
$oauthCodeChallengeMethod = $_REQUEST['code_challenge_method'] ?? 'S256';
// PKCE: only S256 honored, 'plain' rejected like in Login.php
if ($oauthCodeChallengeMethod !== 'S256') $oauthCodeChallengeMethod = 'S256';
if (empty($oauthCodeChallenge)) $oauthCodeChallengeMethod = '';
$result = SticPortalAuthUtils::validateMagicLinkToken($token, $id);

if (!$result) {
    header('Location: index.php?entryPoint=sticPortalLogin&error=invalid_link');
    exit;
}

$bean = $result['bean'];
$type = $result['type'];

// Interstitial: on GET, show a confirmation page instead of consuming the
// token immediately. The token is consumed only on POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if (empty($_SESSION['portal_csrf_token'])) $_SESSION['portal_csrf_token'] = bin2hex(random_bytes(32));
    $csrfToken = $_SESSION['portal_csrf_token'];

    $ss = new Sugar_Smarty();
    $ss->assign('TITLE', SticPortalConfigUtils::get('PORTAL_TITLE', 'SinergiaCRM Portal'));
    $ss->assign('TOKEN', $token);
    $ss->assign('ID', $id);
    $ss->assign('OAUTH_CLIENT_ID', $oauthClientId);
    $ss->assign('OAUTH_REDIRECT_URI', $oauthRedirectUri);
    $ss->assign('OAUTH_STATE', $oauthState);
    $ss->assign('CSRF_TOKEN', $csrfToken);
    $ss->assign('MOD', $portalLang); // STIC-Custom 20261209 AAM - portal UI labels from language files
    $ss->assign('LANG', SticPortalConfigUtils::getHtmlLang()); 
    $ss->assign('CSS_LINK', SticPortalConfigUtils::getPortalCssLink());
    $ss->display('custom/themes/SuiteP/tpls/SticPortalMagicConfirm.tpl');
    exit;
}

// POST: validate CSRF
if (empty($_POST['csrf_token']) || empty($_SESSION['portal_csrf_token']) || !hash_equals((string)$_SESSION['portal_csrf_token'], (string)$_POST['csrf_token'])) {
        header('Location: index.php?entryPoint=sticPortalLogin&error=invalid_link'); exit;
}

// Atomic consumption of the magic link token
global $db;
$tbl = ($type === 'Account') ? 'accounts' : 'contacts';
$result = $db->query("UPDATE $tbl SET stic_portal_magic_token = '', stic_portal_magic_expires = NULL WHERE id = " . $db->quoted($bean->id) . " AND stic_portal_magic_token = " . $db->quoted(hash('sha256', $token)));
if ($db->getAffectedRowCount($result) !== 1) {
        header('Location: index.php?entryPoint=sticPortalLogin&error=invalid_link'); exit;
}

// Check lockout
$lockout = SticPortalAuthUtils::checkLockout($bean);
if ($lockout['locked']) {
    $GLOBALS['log']->debug('MagicLogin DEBUG: account locked');
    header('Location: index.php?entryPoint=sticPortalLogin&error=invalid_link');
    exit;
}

// Check if disabled
if (!$bean->stic_portal_enabled) {
    $GLOBALS['log']->debug('MagicLogin DEBUG: user disabled');
    header('Location: index.php?entryPoint=sticPortalLogin&error=invalid_link');
    exit;
}

// IP lockout applies to magic-link auto-login too (brute-force resilience)
if (SticPortalAuthUtils::isIpLocked($_SERVER['REMOTE_ADDR'] ?? '')) {
    $GLOBALS['log']->debug('MagicLogin DEBUG: ip locked');
    header('Location: index.php?entryPoint=sticPortalLogin&error=invalid_link');
    exit;
}

// Success: create session
SticPortalAuthUtils::resetFailedAttempts($bean);
// Audit with the OAuth app embedded in the link (only when it is a real,
// registered portal client: the link parameters are user-controlled)
$auditClientId = '';
$auditClientName = '';
if ($oauthClientId !== '') {
    $auditClient = BeanFactory::getBean('OAuth2Clients', $oauthClientId);
    if ($auditClient && $auditClient->id && $auditClient->deleted != 1
        && $auditClient->allowed_grant_type === 'portal_authorization_code'
        && !empty($auditClient->redirect_url) && $auditClient->redirect_url === $oauthRedirectUri) {
        $auditClientId = (string) $auditClient->id;
        $auditClientName = (string) $auditClient->name;
    }
}
SticPortalAuthUtils::recordLoginAudit($bean, $type, $bean->stic_portal_username, $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', true, null, 'magic_link_login', $auditClientId, $auditClientName);
SticPortalAuthUtils::sendSecurityNotification($bean, 'new_login');
SticPortalAuthUtils::createPortalSession($bean, $type);

$mustChange = ($bean->stic_portal_force_pw_change || SticPortalAuthUtils::isPasswordExpired($bean));
if ($mustChange && $oauthClientId !== '' && $oauthRedirectUri !== '') {
    $_SESSION['portal_pending_oauth'] = array('client_id' => $oauthClientId, 'redirect_uri' => $oauthRedirectUri, 'state' => $oauthState, 'code_challenge' => $oauthCodeChallenge, 'code_challenge_method' => 'S256');
}
if ($mustChange) {
    header('Location: index.php?entryPoint=sticPortalChangePassword'); exit;
}

// Magic link requested from an OAuth app: continue the authorization back to
// that app instead of going to the portal home (same behavior as password and
// remember-me logins). The context is validated again here — the emailed link
// must never be able to redirect an authorization code to an arbitrary URL.
if ($oauthClientId !== '' && $oauthRedirectUri !== '') {
    $oauthClient = BeanFactory::getBean('OAuth2Clients', $oauthClientId);
    $registeredUrl = $oauthClient->redirect_url ?? '';
    $validClient = $oauthClient && $oauthClient->id && $oauthClient->deleted != 1
        && $oauthClient->allowed_grant_type === 'portal_authorization_code'
        && !empty($registeredUrl) && $oauthRedirectUri === $registeredUrl;
    // same PKCE policy as the login page — public clients must
    // present an S256 challenge.
    if ($validClient && empty($oauthClient->secret) && $oauthCodeChallenge === '') {
        $validClient = false;
    }
    if ($validClient) {
        SticPortalAuthCodeGenerator::generateAndRedirect($bean->id, $type, $oauthClientId, $oauthRedirectUri, $oauthState, $oauthCodeChallenge, $oauthCodeChallengeMethod);
    }
}

// The portal home is always the instance site_url (no PORTAL_HOME_URL setting)
if ($bean->stic_portal_force_pw_change || SticPortalAuthUtils::isPasswordExpired($bean)) {
    header('Location: index.php?entryPoint=sticPortalChangePassword');
    exit;
}
header('Location: ' . SticPortalConfigUtils::getPortalUrl() . '/index.php');
exit;
