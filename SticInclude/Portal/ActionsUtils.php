<?php
/**
 * This file is part of SinergiaCRM.
 * SinergiaCRM is a work developed by SinergiaTIC Association, based on SuiteCRM.
 * Copyright (C) 2013 - 2023 SinergiaTIC Association
 *
 * This program is free software; you can redistribute it and/or modify it under
 * the terms of the GNU Affero General Public License version 3 as published by
 * the Free Software Foundation.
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
require_once 'SticInclude/Portal/ConfigUtils.php';
require_once 'modules/Emails/Email.php';
require_once 'include/SugarPHPMailer.php';
require_once 'include/OutboundEmail/OutboundEmail.php';

/**
 * Shared Portal Actions business logic: send the portal invitation email and
 * the portal password reset email for a Contact/Account.
 *
 * PUBLIC API FOR CUSTOM CODE — call it from anywhere (logic hooks, entry
 * points, custom modules, schedulers...):
 *
 * SticPortalActionsUtils::send('invitation', $bean);
 *  SticPortalActionsUtils::send('pwreset', $bean, $oauthClientId);
 *
 * or the granular methods:
 *
 * SticPortalActionsUtils::sendInvitation($bean, $redirectUri);
 *  SticPortalActionsUtils::sendPasswordReset($bean, $redirectUri);
 *
 * Both the Portal Actions entry points (SticInclude/Portal/Invitation.php and
 * ResetRequest.php, used by the CRM UI popup) and the workflow action
 * (modules/AOW_Actions/actions/actionPortalActions.php) call these methods, so
 * the UI, the workflow and any custom code always execute exactly the same
 * behavior.
 */
class SticPortalActionsUtils
{
    /**
 * Resolve the default portal username for a Contact/Account following the
     * admin configuration (Portal Configuration > General). The special value
     * 'email' (default) uses the record's primary email; any other value is the
     * name of a varchar/text field of the record. Falls back to the primary
     * email when the configured field is empty or does not exist.
     *
 * @param SugarBean $bean Contact or Account.
     * @return string Default username ('' when no source value is available).
     */
    public static function resolveDefaultUsername($bean)
    {
        $settingKey = ($bean->module_dir === 'Accounts') ? 'PORTAL_USERNAME_FIELD_ACCOUNTS' : 'PORTAL_USERNAME_FIELD_CONTACTS';
        $field = SticPortalConfigUtils::get($settingKey, 'email');
        if ($field !== '' && $field !== 'email' && isset($bean->field_defs[$field])) {
            $value = trim((string) ($bean->$field ?? ''));
            if ($value !== '') {
                return $value;
            }
        }
        return SticPortalAuthUtils::getPrimaryEmail($bean);
    }

    /**
 * Ensure the record has a portal username, filling it from the configured
     * default source when empty.
     *
 * @param SugarBean $bean Contact or Account.
     * @return string The portal username ('' when no source value is available).
     */
    public static function ensurePortalUsername($bean)
    {
        if (empty($bean->stic_portal_username)) {
            $username = self::resolveDefaultUsername($bean);
            if ($username !== '') {
                $bean->stic_portal_username = $username;
            }
        }
        return (string) $bean->stic_portal_username;
    }

    /**
 * Send the portal invitation email (welcome message + password setup link).
     * Auto-enables the portal access and fills the portal username from the
     * configured default source when empty.
     *
 * @param SugarBean $bean Contact or Account.
     * @param string $redirectUri Optional external app URL registered on the OAuth2 client.
     * @param string $oauthClientId Optional OAuth2 client id, recorded in the login audit.
     * @param string $oauthClientName Optional OAuth2 client name, recorded in the login audit.
     * @param array $options Optional overrides, as sent by the workflow action:
     *  'template_id'  => string, '' (default) uses the Portal Configuration template,
     *  'to'/'cc'/'bcc'=> array of recipient addresses ('' uses the record's primary email),
     *  'individual'  => bool, send one email per recipient,
     *  'output_smtp'  => string, outbound account name ('' = system),
     *  'from_email'/'from_name'/'reply_to'/'reply_to_name' => sender overrides.
     * @return array array('success' => bool, 'error' => string)
     */
    public static function sendInvitation($bean, $redirectUri = '', $oauthClientId = '', $oauthClientName = '', array $options = array())
    {
        global $sugar_config;

        if (!$bean || !$bean->id) {
            return array('success' => false, 'error' => translate('LBL_PORTAL_ERR_RECORD_NOT_FOUND', 'Administration'));
        }

        $emailAddr = SticPortalAuthUtils::getPrimaryEmail($bean);

        $username = self::ensurePortalUsername($bean);
        if ($username === '') {
            return array('success' => false, 'error' => translate('LBL_PORTAL_ERR_NO_EMAIL_AVAILABLE', 'Administration'));
        }

        $allConfig   = SticPortalConfigUtils::getAll();
        $portalTitle = !empty($allConfig['PORTAL_TITLE']) ? $allConfig['PORTAL_TITLE'] : 'SinergiaCRM Portal';
        $portalUrl   = SticPortalConfigUtils::getPortalUrl();
        $loginUrl    = $portalUrl . '/index.php?entryPoint=sticPortalLogin';
        // If a specific external app was selected, use its URL; otherwise show the portal login URL
        $appUrl      = !empty($redirectUri) ? $redirectUri : $loginUrl;
        $templateKey = ($bean->module_dir === 'Accounts') ? 'PORTAL_TMPL_CRED_ACCOUNTS' : 'PORTAL_TMPL_CRED_CONTACTS';
        // Workflow override: an explicit template wins; '' (default) uses the
        // template selected in Portal Configuration (same as the UI popup).
        $templateId  = ($options['template_id'] ?? '') !== '' ? (string) $options['template_id'] : ($allConfig[$templateKey] ?? '');

        $token   = bin2hex(random_bytes(32));
        $expires = SticPortalAuthUtils::futureDb(86400); // UTC, consistent with validateResetToken() UTC_TIMESTAMP() comparison

        $resetLink = $portalUrl . '/index.php?entryPoint=sticPortalResetConfirm&token=' . urlencode($token) . '&id=' . urlencode($bean->id);
        if (!empty($redirectUri)) {
            $resetLink .= '&redirect_uri=' . urlencode($redirectUri);
        }
        // client_id disambiguates apps that share the same callback URL
        if ($oauthClientId !== '') {
            $resetLink .= '&client_id=' . urlencode($oauthClientId);
        }

        // Get template content (or use defaults)
        // One default invitation per module: Contacts and Accounts use their
        // own $contact_ / $account_ variables, so each module language file
        // holds its own subject and body.
        $inviteStrings = return_module_language($GLOBALS['current_language'], $bean->module_dir);
        $subject  = str_replace('$portal_title', $portalTitle, $inviteStrings['LBL_STIC_PORTAL_INVITATION_SUBJECT']);
        $bodyHtml = $inviteStrings['LBL_STIC_PORTAL_INVITATION_BODY'];

        if (!empty($templateId)) {
            $tmpl = BeanFactory::getBean('EmailTemplates', $templateId);
            if ($tmpl && $tmpl->id) {
                // The chosen template must be accessible to the caller: a
                // crafted request must not exfiltrate template content the
                // user cannot normally open.
                if (!$tmpl->ACLAccess('DetailView')) {
                    return array('success' => false, 'error' => translate('LBL_PORTAL_ERR_TEMPLATE_NOACCESS', 'Administration'));
                }
                if (!empty($tmpl->subject)) $subject = html_entity_decode($tmpl->subject, ENT_QUOTES);
                $tmplBody = SticPortalAuthUtils::getTemplateBodyHtml($tmpl);
                if ($tmplBody !== '') $bodyHtml = $tmplBody;
            }
        }

        // ── Email template variable parsing ─────────────
        // TWO variable groups:
        // 1) Record variables ($contact_xxx / $account_xxx) go through the core
        // SinergiaCRM/SuiteCRM template parser — EmailTemplate::parse_email_template()
        // called with the record and its module (see
        // SticPortalAuthUtils::parsePortalTemplate()). Because the parser walks the
        // record's field definitions, ANY field of this Contact/Account — present now
        // or added in the future — can be referenced from the email templates with the
        // standard SinergiaCRM template syntax ($contact_first_name,
        // $account_stic_identification_number_c, ...), with no portal-specific code
        // changes needed.
        // 2) Portal variables (no record behind them — they do not belong to any module)
        // must be parsed manually and documented:
        // $portal_title, $portal_address, $portal_login_url, $portal_reset_link
        // (see SticPortalAuthUtils::parsePortalTemplate for the full manual list used
        // by every portal email; the record name fields are native parser variables:
        // $contact_full_name / $account_name).
        // $portal_app_name: the OAuth2 app the invitation points to; falls back
        // to the portal title when no app is selected (generic invitation).
        $portalVars = array(
            '$portal_address'      => $appUrl,
            '$portal_login_url'    => $loginUrl,
            '$portal_title'        => $portalTitle,
            '$portal_app_name'     => ($oauthClientName !== '') ? $oauthClientName : $portalTitle,
            '$portal_reset_link'   => $resetLink,
        );
        $subject  = SticPortalAuthUtils::parsePortalTemplate($subject, $bean, $portalVars);
        $bodyHtml = SticPortalAuthUtils::parsePortalTemplate($bodyHtml, $bean, $portalVars);

        // Recipients: workflow-provided addresses, falling back to the record's
        // primary email (the behavior of the Portal Actions popup).
        $toList = array_values(array_filter(array_map('trim', (array) ($options['to'] ?? array()))));
        if (empty($toList)) {
            if (empty($emailAddr)) {
                return array('success' => false, 'error' => translate('LBL_PORTAL_ERR_NO_EMAIL', 'Administration'));
            }
            $toList = array($emailAddr);
        }
        $ccList = !empty($options['cc']) ? (array) $options['cc'] : array();
        $bccList = !empty($options['bcc']) ? (array) $options['bcc'] : array();

        $sent = !empty($options['individual'])
            ? self::sendMailEach($subject, $bodyHtml, $toList, $ccList, $bccList, $options)
            : self::sendMail($subject, $bodyHtml, $toList, $ccList, $bccList, $options);
        if (!$sent) {
            return array('success' => false, 'error' => translate('LBL_PORTAL_ERR_EMAIL_FAILED', 'Administration'));
        }

        // Email sent successfully: NOW persist the token so it is only
        // invalidated when the new link has actually been delivered.
        $bean->stic_portal_reset_token    = hash('sha256', $token);
        $bean->stic_portal_reset_expires = $expires;
        $bean->stic_portal_enabled = 1; // Auto-enable portal when invitation is sent
        $bean->new_with_id = false;
        $bean->process_save_dates = false;
        try {
            $bean->save();
        } catch (RuntimeException $e) {
            // A duplicated portal username must surface as a per-record error, never as a fatal that aborts the whole batch.
            $GLOBALS['log']->error(__METHOD__ . ' - save rejected for ' . $bean->module_dir . ':' . $bean->id . ': ' . $e->getMessage());
            return array('success' => false, 'error' => $e->getMessage());
        }

        // Archive the sent email so it appears in the record's History subpanel
        self::archiveSentEmail($bean, $subject, $bodyHtml, $toList, $ccList, $bccList, $options);

        SticPortalAuthUtils::recordLoginAudit($bean, $bean->module_name, $bean->stic_portal_username,
            $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', true, null, 'invitation_sent', $oauthClientId, $oauthClientName);
        return array('success' => true, 'error' => '');
    }

    /**
 * Send the portal password reset email. Auto-enables the portal access and
     * fills the portal username from the configured default source when empty.
     *
 * @param SugarBean $bean Contact or Account.
     * @param string $redirectUri Optional external app URL registered on the OAuth2 client.
     * @param string $oauthClientId Optional OAuth2 client id, recorded in the login audit.
     * @param string $oauthClientName Optional OAuth2 client name, recorded in the login audit.
     * @param array $options Optional overrides, as sent by the workflow action —
     *  see sendInvitation() for the supported keys.
     * @return array array('success' => bool, 'error' => string)
     */
    public static function sendPasswordReset($bean, $redirectUri = '', $oauthClientId = '', $oauthClientName = '', array $options = array())
    {
        global $sugar_config;

        if (!$bean || !$bean->id) {
            return array('success' => false, 'error' => translate('LBL_PORTAL_ERR_RECORD_NOT_FOUND', 'Administration'));
        }

        $username = self::ensurePortalUsername($bean);
        if ($username === '') {
            return array('success' => false, 'error' => translate('LBL_PORTAL_ERR_NO_EMAIL_AVAILABLE', 'Administration'));
        }

        $portalUrl   = SticPortalConfigUtils::getPortalUrl();
        $portalTitle = SticPortalConfigUtils::get('PORTAL_TITLE', 'SinergiaCRM Portal');
        // Workflow override: an explicit template wins; '' (default) uses the
        // template selected in Portal Configuration (same as the UI popup).
        $templateId  = ($options['template_id'] ?? '') !== '' ? (string) $options['template_id'] : SticPortalConfigUtils::get('PORTAL_TMPL_RESET', '');

        // Load the raw template once; record/portal variables are parsed below.
        // The chosen template must be accessible to the caller (same guard as
        // the invitation path).
        $tmpl        = !empty($templateId) ? BeanFactory::getBean('EmailTemplates', $templateId) : null;
        $hasTemplate = ($tmpl && $tmpl->id);
        if ($hasTemplate && !$tmpl->ACLAccess('DetailView')) {
            return array('success' => false, 'error' => translate('LBL_PORTAL_ERR_TEMPLATE_NOACCESS', 'Administration'));
        }
        $subject     = ($hasTemplate && !empty($tmpl->subject)) ? html_entity_decode($tmpl->subject, ENT_QUOTES) : 'Password Reset';
        $bodyHtml    = $hasTemplate ? SticPortalAuthUtils::getTemplateBodyHtml($tmpl) : '';
        if ($bodyHtml === '') {
            $bodyHtml = '<p>A password reset link has been generated for your account.</p><p>Application: $portal_app_name</p><p>Click here to reset your password: <a href="$portal_reset_link">Reset Password</a></p><p>This link expires in 24 hours.</p>';
        }

        $token = bin2hex(random_bytes(32));

        $link = $portalUrl . '/index.php?entryPoint=sticPortalResetConfirm&token=' . urlencode($token) . '&id=' . urlencode($bean->id);
        if (!empty($redirectUri)) $link .= '&redirect_uri=' . urlencode($redirectUri);
        // client_id disambiguates apps that share the same callback URL
        if ($oauthClientId !== '') $link .= '&client_id=' . urlencode($oauthClientId);

        // Portal variables are parsed manually; record variables go through the
        // SinergiaCRM template parser (see SticPortalAuthUtils::parsePortalTemplate()).
        $portalVars = SticPortalAuthUtils::getStandardPortalVars($bean, $oauthClientName) + array(
            '$portal_reset_link' => $link,
        );
        $subjectParsed  = SticPortalAuthUtils::parsePortalTemplate($subject, $bean, $portalVars);
        $bodyHtmlParsed = SticPortalAuthUtils::parsePortalTemplate($bodyHtml, $bean, $portalVars);

        // Recipients: workflow-provided addresses, falling back to the record's
        // primary email / portal username (the behavior of the Portal Actions popup).
        $fallbackAddr = SticPortalAuthUtils::getPrimaryEmail($bean) ?: $bean->stic_portal_username;
        $toList = !empty($options['to']) ? (array) $options['to'] : array($fallbackAddr);
        $ccList = !empty($options['cc']) ? (array) $options['cc'] : array();
        $bccList = !empty($options['bcc']) ? (array) $options['bcc'] : array();

        $sent = !empty($options['individual'])
            ? self::sendMailEach($subjectParsed, $bodyHtmlParsed, $toList, $ccList, $bccList, $options)
            : self::sendMail($subjectParsed, $bodyHtmlParsed, $toList, $ccList, $bccList, $options);
        if (!$sent) {
            return array('success' => false, 'error' => translate('LBL_PORTAL_ERR_EMAIL_FAILED', 'Administration'));
        }

        // Email sent successfully: NOW persist the token so it is only
        // invalidated when the new link has actually been delivered.
        $bean->stic_portal_reset_token   = hash('sha256', $token);
        $bean->stic_portal_reset_expires = SticPortalAuthUtils::futureDb(3600); // UTC, consistent with validateResetToken() UTC_TIMESTAMP() comparison
        $bean->new_with_id = false;
        $bean->process_save_dates = false;
        try {
            $bean->save();
        } catch (RuntimeException $e) {
            $GLOBALS['log']->error(__METHOD__ . ' - save rejected for ' . $bean->module_dir . ':' . $bean->id . ': ' . $e->getMessage());
            return array('success' => false, 'error' => $e->getMessage());
        }

        // Archive the sent email so it appears in the record's History subpanel
        self::archiveSentEmail($bean, $subjectParsed, $bodyHtmlParsed, $toList, $ccList, $bccList, $options);

        SticPortalAuthUtils::recordLoginAudit($bean, $bean->module_name, $bean->stic_portal_username,
            $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', true, null, 'crm_pwd_reset_request', $oauthClientId, $oauthClientName);
        SticPortalAuthUtils::sendSecurityNotification($bean, 'reset_requested');
        return array('success' => true, 'error' => '');
    }

    /**
 * Public convenience entry point: run a portal action on a Contact/Account.
     *
 * Intended for custom code (logic hooks, entry points, schedulers...) that
     * wants to trigger a portal invitation or password reset with one call:
     *
 *  SticPortalActionsUtils::send('invitation', $bean);
     *  SticPortalActionsUtils::send('pwreset', $bean, $oauthClientId);
     *
 * @param string $action 'invitation' (welcome + password setup) or 'pwreset'.
     * @param SugarBean $bean Contact or Account the action applies to.
     * @param string $appId Optional portal OAuth2 client id; its registered
     *  redirect_url is embedded in the password-setup link
     *  so the user lands on that app after setting the password.
     * @return array array('success' => bool, 'error' => string)
     */
    /**
 * Validate a redirect_uri presented by an external caller against the set
     * of registered portal OAuth2 clients. Unmatched URIs are dropped: only
     * registered callbacks may appear in links built by the portal emails.
     *
 * @return string The validated URI, or '' when it is not registered.
     */
    /**
     * Resolve the portal OAuth2 client that registered $redirectUri.
     * Used where only the callback is known (e.g. the reset-confirm email link)
     * but the audit should still name the app.
     *
     * @param string $redirectUri
     * @return SugarBean|null
     */
    public static function getPortalClientByRedirectUri($redirectUri)
    {
        global $db;
        $redirectUri = trim((string) $redirectUri);
        if ($redirectUri === '') return null;
        $row = $db->fetchByAssoc($db->limitQuery(
            "SELECT id FROM oauth2clients WHERE allowed_grant_type='portal_authorization_code' AND deleted=0 AND redirect_url=" . $db->quoted($redirectUri),
            0, 1
        ));
        if (!$row) return null;
        $client = BeanFactory::getBean('OAuth2Clients', $row['id']);
        return ($client && $client->id) ? $client : null;
    }

    public static function validateRedirectUri($redirectUri)
    {
        global $db;
        $redirectUri = trim((string) $redirectUri);
        if ($redirectUri === '') return '';
        $r = $db->query("SELECT redirect_url FROM oauth2clients WHERE allowed_grant_type='portal_authorization_code' AND deleted=0");
        while ($row = $db->fetchByAssoc($r)) {
            if (!empty($row['redirect_url']) && $row['redirect_url'] === $redirectUri) {
                return $redirectUri;
            }
        }
        $GLOBALS['log']->warning(__METHOD__ . ' - Dropped unregistered redirect_uri');
        return '';
    }

    public static function send($action, $bean, $appId = '', array $options = array())
    {
        $redirectUri = '';
        $oauthClientId = '';
        $oauthClientName = '';
        if ($appId !== '') {
            $client = BeanFactory::getBean('OAuth2Clients', $appId);
            if ($client && $client->id && $client->deleted != 1 && $client->allowed_grant_type === 'portal_authorization_code') {
                $redirectUri = $client->redirect_url ?? '';
                $oauthClientId = (string) $client->id;
                $oauthClientName = (string) $client->name;
            }
        } elseif (!empty($options['redirect_uri'])) {
            // No app selected: an explicit redirect_uri may still be provided
            // (e.g. the Portal Actions popup of the CRM UI) — but only
            // registered callbacks are honored, to prevent phishing links.
            $redirectUri = self::validateRedirectUri($options['redirect_uri']);
        }
        if ($action === 'pwreset') {
            return self::sendPasswordReset($bean, $redirectUri, $oauthClientId, $oauthClientName, $options);
        }
        return self::sendInvitation($bean, $redirectUri, $oauthClientId, $oauthClientName, $options);
    }

    /**
 * Resolve the outbound account and the sender identity for a portal email.
     * Shared by sendMail() and archiveSentEmail() so the archived Emails record
     * shows the same From as the message that was actually sent.
     *
 * @param array $options Optional overrides: 'output_smtp', 'from_email', 'from_name'.
     * @return array array(OutboundEmail, fromEmail, fromName)
     */
    private static function resolveOutboundAndSender(array $options = array())
    {
        $emailObj = new Email();
        $defaults = $emailObj->getSystemDefaultEmail();

        $mailerName = (string) ($options['output_smtp'] ?? '');
        $outboundEmail = new OutboundEmail();
        if ($mailerName === '' || $mailerName === 'system') {
            $outboundEmail = $outboundEmail->getSystemMailerSettings();
        } else {
            $user = new User();
            $user->getSystemUser();
            $outboundEmail = $outboundEmail->getMailerByName($user, $mailerName);
        }

        $fromEmail = (string) ($options['from_email'] ?? '');
        $fromName  = (string) ($options['from_name'] ?? '');
        $fromEmail = $fromEmail !== '' ? $fromEmail : (!empty($outboundEmail->smtp_from_addr) ? $outboundEmail->smtp_from_addr : ($defaults['email'] ?? ''));
        $fromName  = $fromName !== '' ? $fromName : (!empty($outboundEmail->smtp_from_name) ? $outboundEmail->smtp_from_name : ($defaults['name'] ?? ''));
        return array($outboundEmail, $fromEmail, $fromName);
    }

    /**
 * Archive the sent email as an Emails record related to the Contact/Account,
     * so it appears in the record's History subpanel (the same place where
     * emails archived from the CRM show up).
     *
 * @param SugarBean $bean Contact or Account the email was sent to.
     * @param string $subject Parsed email subject.
     * @param string $bodyHtml Parsed HTML body.
     * @param array $toList Recipient addresses.
     * @param array $ccList CC addresses.
     * @param array $bccList BCC addresses.
     * @param array $options Optional mailer overrides (same keys as sendMail()).
     * @return string|false The archived Emails id, or false on failure.
     */
    public static function archiveSentEmail($bean, $subject, $bodyHtml, $toList, $ccList = array(), $bccList = array(), array $options = array())
    {
        try {
            $toList = array_values(array_filter(array_map('trim', (array) $toList)));
            if (empty($toList)) {
                return false;
            }
            list(, $fromEmail, $fromName) = self::resolveOutboundAndSender($options);
            $bodyText = strip_tags(str_replace(array('<br>', '</p>'), array("\n", "\n\n"), $bodyHtml));

            // Redact any reset/magic link token from the archived body so the
            // History subpanel never exposes a live credential.
            $redactedHtml = preg_replace('/([?&]token=)[^&"\'\s<]+/i', '$1[redacted]', $bodyHtml);
            $redactedText = strip_tags(str_replace(array('<br>', '</p>'), array("\n", "\n\n"), $redactedHtml));

            $emailBean = BeanFactory::newBean('Emails');
            $emailBean->type = 'out';
            $emailBean->status = 'sent';
            $emailBean->name = $subject;
            $emailBean->description_html = $redactedHtml;
            $emailBean->description = $redactedText;
            // from_addr drives the emails_email_addr_rel 'from' link;
            // from_addr_name is the display form stored in emails_text.
            $emailBean->from_addr = $fromEmail;
            $emailBean->from_addr_name = ($fromName !== '' ? $fromName . ' <' . $fromEmail . '>' : $fromEmail);
            $emailBean->to_addrs = implode(', ', $toList);
            $emailBean->to_addrs_names = $emailBean->to_addrs;
            $ccList = array_values(array_filter(array_map('trim', (array) $ccList)));
            if (!empty($ccList)) {
                $emailBean->cc_addrs = implode(', ', $ccList);
                $emailBean->cc_addrs_names = $emailBean->cc_addrs;
            }
            $bccList = array_values(array_filter(array_map('trim', (array) $bccList)));
            if (!empty($bccList)) {
                $emailBean->bcc_addrs = implode(', ', $bccList);
                $emailBean->bcc_addrs_names = $emailBean->bcc_addrs;
            }
            $emailBean->date_sent_received = $GLOBALS['timedate']->nowDb();
            $emailBean->assigned_user_id = !empty($bean->assigned_user_id) ? $bean->assigned_user_id : ($GLOBALS['current_user']->id ?? '');
            $emailBean->save();

            // Relate to the Contact/Account so the email shows in the
            // History subpanel of the detail view.
            $rel = ($bean->module_dir === 'Accounts') ? 'accounts' : 'contacts';
            if ($emailBean->load_relationship($rel)) {
                $emailBean->$rel->add($bean->id);
            }
            return $emailBean->id;
        } catch (Exception $e) {
            $GLOBALS['log']->error(__METHOD__ . ' - Failed to archive portal email for ' . $bean->module_dir . ':' . $bean->id . ': ' . $e->getMessage());
            return false;
        }
    }

    /**
 * Send an HTML email through the configured outbound account.
     *
 * The sender identity defaults to the system SMTP account (avoids
     * SendAsDenied when the CRM notification address differs from the
     * authenticated outbound mailbox). The workflow action can override the
     * outbound account and sender identity through $options (same parameters as
     * the Send Email workflow action).
     *
 * @param string $subject Parsed email subject.
     * @param string $bodyHtml Parsed HTML body.
     * @param array $toList Recipient addresses.
     * @param array $ccList CC addresses.
     * @param array $bccList BCC addresses.
     * @param array $options Optional mailer overrides: 'output_smtp',
     *  'from_email', 'from_name', 'reply_to', 'reply_to_name'.
     * @return bool True when the email was accepted by the mailer.
     */
    public static function sendMail($subject, $bodyHtml, $toList, $ccList = array(), $bccList = array(), array $options = array())
    {
        $toList = array_values(array_filter(array_map('trim', (array) $toList)));
        if (empty($toList)) return false;
        $ccList = array_values(array_filter(array_map('trim', (array) $ccList)));
        $bccList = array_values(array_filter(array_map('trim', (array) $bccList)));
        $bodyText = strip_tags(str_replace(array('<br>', '</p>'), array("\n", "\n\n"), $bodyHtml));

        // Outbound account + sender identity (shared with archiveSentEmail())
        list($outboundEmail, $fromEmail, $fromName) = self::resolveOutboundAndSender($options);

        $log = __CLASS__ . '::' . __METHOD__;
        $mailer = new SugarPHPMailer();
        $mailer->Mailer = 'smtp';
        $mailer->Host = $outboundEmail->mail_smtpserver;
        $mailer->Port = $outboundEmail->mail_smtpport;
        // Diagnostics for "SMTP Error: data not accepted" issues: send
        // parameters at debug level, SMTP conversation and mailer error at
        // failure time (below). The conversation of every send is captured in
        // the mailer's fullSmtpLog by SugarPHPMailer::send().
        $GLOBALS['log']->debug($log . " - mailer: host={$outboundEmail->mail_smtpserver} port={$outboundEmail->mail_smtpport} ssl={$outboundEmail->mail_smtpssl} auth=" . (int)$outboundEmail->mail_smtpauth_req . ' account=' . $outboundEmail->name . ' type=' . $outboundEmail->type);
        // The SMTP conversation is captured by SugarPHPMailer::send() into
        // fullSmtpLog (see the failure dump below); no Debugoutput needed.
        if ($outboundEmail->mail_smtpssl == 1) {
            $mailer->SMTPSecure = 'ssl';
        }
        if ($outboundEmail->mail_smtpssl == 2) {
            $mailer->SMTPSecure = 'tls';
        }
        if ($outboundEmail->mail_smtpauth_req) {
            $mailer->SMTPAuth = true;
            $mailer->Username = $outboundEmail->mail_smtpuser;
            $mailer->Password = $outboundEmail->mail_smtppass;
        }

        $mailer->From = $fromEmail;
        $mailer->FromName = $fromName;
        isValidEmailAddress($mailer->From);

        $mailer->Subject  = $subject;
        $mailer->Body     = $bodyHtml;
        $mailer->AltBody  = $bodyText;
        $mailer->isHTML(true);
        $GLOBALS['log']->debug($log . ' - mailer debug: recipient_count=' . count($toList) . ' cc_count=' . count($ccList) . ' bcc_count=' . count($bccList) . ' subject_len=' . strlen($subject));
        $GLOBALS['log']->debug($log . ' - bodyLen=' . strlen($bodyHtml) . ' altLen=' . strlen($bodyText) . ' mailerClass=' . get_class($mailer));

        $toName = (string) ($options['to_name'] ?? '');
        foreach ($toList as $to) {
            $mailer->addAddress($to, $toName);
        }
        foreach ($ccList as $cc) {
            $mailer->addCC($cc);
        }
        foreach ($bccList as $bcc) {
            $mailer->addBCC($bcc);
        }
        $replyTo = (string) ($options['reply_to'] ?? '');
        if ($replyTo !== '') {
            $mailer->addReplyTo($replyTo, (string) ($options['reply_to_name'] ?? ''));
        }

        $result = $mailer->Send();
        if (!$result) {
            // SugarPHPMailer captures the full SMTP conversation (with the AUTH
            // exchange obfuscated) in fullSmtpLog via its own Debugoutput
            // callback — dump it on failure to see the raw server response to
            // the DATA phase ("SMTP Error: data not accepted").
            $smtpLog = (string) ($mailer->fullSmtpLog ?? '');
            // Redact any reset/magic token from the SMTP log
            $smtpLog = preg_replace('/(token=)[^&\s<]+/i', '$1[redacted]', $smtpLog);
            $GLOBALS['log']->fatal($log . ' - Send FAILED: ' . $mailer->ErrorInfo);
            if ($smtpLog !== '') {
                $GLOBALS['log']->fatal($log . " - SMTP full log:\n" . $smtpLog);
            }
        }
        return $result;
    }

    /**
 * "Send Individual Emails": one separate email per recipient, as in the
     * Send Email workflow action (each recipient only sees their own address).
     *
 * @return bool True when every email was accepted by the mailer.
     */
    private static function sendMailEach($subject, $bodyHtml, $toList, $ccList = array(), $bccList = array(), array $options = array())
    {
        $allOk = true;
        foreach ((array) $toList as $toOne) {
            if (!self::sendMail($subject, $bodyHtml, array($toOne), $ccList, $bccList, $options)) {
                $allOk = false;
            }
        }
        return $allOk;
    }
}
