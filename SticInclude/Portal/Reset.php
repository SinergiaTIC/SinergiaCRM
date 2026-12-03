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

require_once 'SticInclude/Portal/AuthUtils.php';

if (session_status() === PHP_SESSION_NONE) session_start();
$message = '';
$error   = $_GET["error"] ?? '';
// Map error codes to user-friendly messages (review 6111378875)
$errorMessages = array(
    'invalid'  => 'This password reset link is invalid. Please request a new one.',
    'expired'  => 'This password reset link has expired. Please request a new one.',
    'used'     => 'This password reset link has already been used. Please request a new one.',
);
if (isset($errorMessages[$error])) {
    $error = $errorMessages[$error];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Honeypot: bots auto-fill the hidden field; skip silently (generic response either way).
    if (!empty($_POST['reset_hp'])) {
        $message = 'If the account exists, a reset link has been sent to your email.';
    } elseif (empty($_POST['csrf_token']) || empty($_SESSION['portal_csrf_token']) || !hash_equals((string)$_SESSION['portal_csrf_token'], (string)$_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $username = $_POST['username'] ?? '';
        // Same anti-abuse throttle as the magic-link endpoint: per-username and
        // shared per-IP budget (prevents email bombing of known users).
        if (SticPortalAuthUtils::isMagicLinkRateLimited($username, 'username')
            || SticPortalAuthUtils::isMagicLinkRateLimited($_SERVER['REMOTE_ADDR'] ?? '', 'ip')) {
            $message = 'If the account exists, a reset link has been sent to your email.';
        } else
        $result = SticPortalAuthUtils::getPortalUserByUsername($username);
        if ($result) {
            $bean = $result['bean'];
            $rawToken = SticPortalAuthUtils::generateResetToken($bean);
            SticPortalAuthUtils::sendSecurityNotification($bean, 'reset_requested');
            // Also send the actual reset link email
            sendResetLinkEmail($bean, $rawToken);
        }
        $message = 'If the account exists, a reset link has been sent to your email.';
    }
}

if (empty($_SESSION['portal_csrf_token'])) $_SESSION['portal_csrf_token'] = bin2hex(random_bytes(32));
$csrfToken = $_SESSION['portal_csrf_token'];

$ss = new Sugar_Smarty();
$ss->assign('TITLE', 'Reset Password');
$ss->assign('ERROR', $error);
$ss->assign('MESSAGE', $message);
$ss->assign('CSRF_TOKEN', $csrfToken);
$ss->display('custom/themes/SuiteP/tpls/SticPortalReset.tpl');

function sendResetLinkEmail($bean, $rawToken) {
    $portalUrl = SticPortalConfigUtils::get('PORTAL_HOME_URL', '') ?: ($GLOBALS['sugar_config']['site_url'] ?? '');
    $portalUrl = rtrim($portalUrl, '/');
    $link = $portalUrl . '/index.php?entryPoint=sticPortalResetConfirm&token=' . urlencode($rawToken) . '&id=' . urlencode($bean->id);

    $templateId = SticPortalConfigUtils::get('PORTAL_TMPL_RESET', '');
    $to = SticPortalAuthUtils::getPrimaryEmail($bean);
    if (empty($to) || empty($templateId)) return;

    $tmpl = BeanFactory::getBean('EmailTemplates', $templateId);
    if (!$tmpl || !$tmpl->id) return;

    $subject  = html_entity_decode($tmpl->subject, ENT_QUOTES);
    $bodyHtml = SticPortalAuthUtils::getTemplateBodyHtml($tmpl);

    // Portal variables are parsed manually; record variables go through the
    // SinergiaCRM template parser (see SticPortalAuthUtils::parsePortalTemplate()).
    $portalVars = [
        '$portal_reset_link' => $link,
        '$portal_address'    => $portalUrl,
        '$portal_title'      => SticPortalConfigUtils::get('PORTAL_TITLE', 'SinergiaCRM Portal'),
    ];
    $subject  = SticPortalAuthUtils::parsePortalTemplate($subject, $bean, $portalVars);
    $bodyHtml = SticPortalAuthUtils::parsePortalTemplate($bodyHtml, $bean, $portalVars);
    $bodyText = strip_tags(str_replace(['<br>', '</p>'], ["\n", "\n\n"], $bodyHtml));

    require_once 'include/SugarPHPMailer.php';
    $mailer = new SugarPHPMailer();
    $mailer->setMailerForSystem();
    $mailer->From     = $GLOBALS['sugar_config']['notify_fromaddress'] ?? 'no-reply@crm.local';
    $mailer->FromName = SticPortalConfigUtils::get('PORTAL_TITLE', 'SinergiaCRM Portal');
    $mailer->Subject  = $subject;
    $mailer->Body     = $bodyHtml;
    $mailer->AltBody  = $bodyText;
    $mailer->isHTML(true);
    $mailer->addAddress($to);
    $mailer->Send();
}
