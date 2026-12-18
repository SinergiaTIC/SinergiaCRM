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

if (session_status() === PHP_SESSION_NONE) session_start();
$message = '';
$error   = $_GET["error"] ?? '';

// OAuth context (present when the reset was requested from an external app's
// login page): validate the client and its registered redirect_uri so the link
// email can carry the app callback and the flow returns there after the change.
$oauthRedirectUri = SticPortalActionsUtils::validateRedirectUri($_REQUEST['redirect_uri'] ?? '');
$oauthClientId    = '';
$oauthClientName  = '';
$client = !empty($_REQUEST['client_id']) ? BeanFactory::getBean('OAuth2Clients', $_REQUEST['client_id']) : null;
if ($client && $client->id && $client->deleted != 1 && $client->allowed_grant_type === 'portal_authorization_code') {
    $oauthClientId = (string) $client->id;
    $oauthClientName = (string) $client->name;
} else {
    // A redirect_uri without a valid portal client context is dropped
    $oauthRedirectUri = '';
}
// Map error codes to user-friendly messages
$errorMessages = array(
    'invalid'  => $portalLang['LBL_PORTAL_MSG_RESET_INVALID'],
    'expired'  => $portalLang['LBL_PORTAL_MSG_RESET_EXPIRED'],
    'used'     => $portalLang['LBL_PORTAL_MSG_RESET_USED'],
);
if (isset($errorMessages[$error])) {
    $error = $errorMessages[$error];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Honeypot: bots auto-fill the hidden field; skip silently (generic response either way).
    if (!empty($_POST['reset_hp'])) {
        $message = $portalLang['LBL_PORTAL_MSG_RESET_SENT'];
    } elseif (empty($_POST['csrf_token']) || empty($_SESSION['portal_csrf_token']) || !hash_equals((string)$_SESSION['portal_csrf_token'], (string)$_POST['csrf_token'])) {
        $error = $portalLang['LBL_PORTAL_MSG_INVALID_REQUEST'];
    } else {
        $username = $_POST['username'] ?? '';
        // Same anti-abuse throttle as the magic-link endpoint: per-username and
        // shared per-IP budget (prevents email bombing of known users).
        if (SticPortalAuthUtils::isMagicLinkRateLimited($username, 'username')
            || SticPortalAuthUtils::isMagicLinkRateLimited($_SERVER['REMOTE_ADDR'] ?? '', 'ip')) {
            $message = $portalLang['LBL_PORTAL_MSG_RESET_SENT'];
        } else {
            $result = SticPortalAuthUtils::getPortalUserByUsername($username);
            if ($result) {
                $bean = $result['bean'];
                $rawToken = SticPortalAuthUtils::generateResetToken($bean);
                SticPortalAuthUtils::sendSecurityNotification($bean, 'reset_requested');
                // Also send the actual reset link email. The app name must be
                // passed explicitly: PHP functions do not see the outer scope.
                sendResetLinkEmail($bean, $rawToken, $oauthRedirectUri, (string) $oauthClientName, $oauthClientId);
                // Audit: password reset requested from the portal (not from the CRM UI),
                // including the OAuth app the request came from (when any)
                SticPortalAuthUtils::recordLoginAudit($bean, $result['type'], $bean->stic_portal_username,
                    $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', true, null, 'portal_pwd_reset_request',
                    $oauthClientId, $oauthClientName);
            }
        }
        $message = $portalLang['LBL_PORTAL_MSG_RESET_SENT'];
    }
}

if (empty($_SESSION['portal_csrf_token'])) $_SESSION['portal_csrf_token'] = bin2hex(random_bytes(32));
$csrfToken = $_SESSION['portal_csrf_token'];

$ss = new Sugar_Smarty();
$ss->assign('TITLE', $portalLang['LBL_PORTAL_UI_RESET_PASSWORD']);
$ss->assign('ERROR', $error);
$ss->assign('MESSAGE', $message);
$ss->assign('MOD', $portalLang);
$ss->assign('CSRF_TOKEN', $csrfToken);
$ss->assign('OAUTH_REDIRECT_URI', $oauthRedirectUri);
$ss->assign('LANG', SticPortalConfigUtils::getHtmlLang()); 
$ss->assign('CSS_LINK', SticPortalConfigUtils::getPortalCssLink());
$ss->display('custom/themes/SuiteP/tpls/SticPortalReset.tpl');

function sendResetLinkEmail($bean, $rawToken, $redirectUri = '', $appName = '', $clientId = '') {
    $portalUrl = SticPortalConfigUtils::getPortalUrl();
    $link = $portalUrl . '/index.php?entryPoint=sticPortalResetConfirm&token=' . urlencode($rawToken) . '&id=' . urlencode($bean->id);
    // Validated app callback (requested from an external app): the flow returns
    // there after the password change, instead of the generic portal login.
    if (!empty($redirectUri)) $link .= '&redirect_uri=' . urlencode($redirectUri);
    // client_id disambiguates apps that share the same callback URL
    if (!empty($clientId)) $link .= '&client_id=' . urlencode($clientId);

    $templateId = SticPortalConfigUtils::get('PORTAL_TMPL_RESET', '');
    $to = SticPortalAuthUtils::getPrimaryEmail($bean);
    if (empty($to) || empty($templateId)) return;

    $tmpl = BeanFactory::getBean('EmailTemplates', $templateId);
    if (!$tmpl || !$tmpl->id) return;

    $subject  = html_entity_decode($tmpl->subject, ENT_QUOTES);
    $bodyHtml = SticPortalAuthUtils::getTemplateBodyHtml($tmpl);

    // Portal variables are parsed manually; record variables go through the
    // SinergiaCRM template parser (see SticPortalAuthUtils::parsePortalTemplate()).
    $portalVars = SticPortalAuthUtils::getStandardPortalVars($bean, (string) $appName) + [
        '$portal_reset_link' => $link,
    ];
    $subject  = SticPortalAuthUtils::parsePortalTemplate($subject, $bean, $portalVars);
    $bodyHtml = SticPortalAuthUtils::parsePortalTemplate($bodyHtml, $bean, $portalVars);

    // Canonical portal sender: outbound account resolution, SMTP diagnostics
    // and token-redacted failure log, all in one place (ActionsUtils::sendMail).
    $sent = SticPortalActionsUtils::sendMail(
        $subject, $bodyHtml, array($to), array(), array(),
        array('from_name' => SticPortalConfigUtils::get('PORTAL_TITLE', 'SinergiaCRM Portal'))
    );
    if ($sent) {
        // Archive in the record's History so every portal email is related
        // to its Contact/Account (tokens are redacted by the archiver).
        SticPortalActionsUtils::archiveSentEmail($bean, $subject, $bodyHtml, array($to));
    }
}
