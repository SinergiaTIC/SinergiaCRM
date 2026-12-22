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

require_once 'SticInclude/Portal/ConfigUtils.php';

/**
 * Portal authentication utilities.
 *
 * Handles password hashing, login, lockout, sessions,
 * password reset/magic link tokens, security notifications,
 * login audit, and the before_save logic hook.
 *
 * All methods are static — no instantiation needed.
 */
class SticPortalAuthUtils
{
    /** @var TimeDate|null Cached TimeDate instance. */
    private static $timeDate;

    /** @return TimeDate */
    private static function td()
    {
        if (!self::$timeDate) self::$timeDate = TimeDate::getInstance();
        return self::$timeDate;
    }

    /** @return string Current datetime in DB format. */
    private static function nowDb()
    {
        return self::td()->nowDb();
    }

    /** @return string Future datetime in DB format, $seconds from now. */
    public static function futureDb($seconds)
    {
        return self::td()->getNow()->modify("+{$seconds} seconds")->asDb();
    }

    // ── Password hashing ──────────────────────────────────────────

    /** Hash a plaintext password with bcrypt. */
    public static function hashPassword($plainPassword)
    {
        return password_hash($plainPassword, PASSWORD_DEFAULT);
    }

    /** Verify a plaintext password against a stored bcrypt hash. */
    public static function verifyPassword($plainPassword, $hash)
    {
        return password_verify($plainPassword, $hash);
    }

    /** Check if a stored hash needs rehashing (algorithm/cost changed). */
    public static function needsRehash($hash)
    {
        return password_needs_rehash($hash, PASSWORD_DEFAULT);
    }

    // ── User lookup ──────────────────────────────────────────────

    /**
 * Look up a portal-enabled user by username.
     * Searches Contacts first, then Accounts.
     *
 * @param string $username Portal username (usually the email).
     * @return array|null ['bean' => SugarBean, 'type' => 'Contact'|'Account'] or null if not found.
     */
    public static function getPortalUserByUsername($username)
    {
        global $db;
        $GLOBALS['log']->debug(__METHOD__ . " - Looking up portal user by username: $username");
        $uname = $db->quoted($username);
        $result = $db->limitQuery("SELECT c.id FROM contacts c WHERE c.deleted=0 AND c.stic_portal_enabled=1 AND c.stic_portal_username=$uname ORDER BY c.date_entered ASC", 0, 1);
        $row = $db->fetchByAssoc($result);
        if ($row) {
            $bean = BeanFactory::getBean('Contacts', $row['id']);
            if ($bean && $bean->id) {
                self::loadCustomFields($bean, 'contacts_cstm');
                $GLOBALS['log']->debug(__METHOD__ . " - Found Contact: {$bean->id}");
                return array('bean' => $bean, 'type' => 'Contact');
            }
        }
        $result = $db->limitQuery("SELECT a.id FROM accounts a WHERE a.deleted=0 AND a.stic_portal_enabled=1 AND a.stic_portal_username=$uname ORDER BY a.date_entered ASC", 0, 1);
        $row = $db->fetchByAssoc($result);
        if ($row) {
            $bean = BeanFactory::getBean('Accounts', $row['id']);
            if ($bean && $bean->id) {
                self::loadCustomFields($bean, 'accounts_cstm');
                $GLOBALS['log']->debug(__METHOD__ . " - Found Account: {$bean->id}");
                return array('bean' => $bean, 'type' => 'Account');
            }
        }
        $GLOBALS['log']->debug(__METHOD__ . " - Portal user not found: $username");
        return null;
    }

    /**
 * Check whether a portal username is already in use by another record
     * (Contacts or Accounts), excluding the given record.
     *
 * @param string $username The username to check.
     * @param string $excludeModule Module of the record being saved (Contacts/Accounts).
     * @param string $excludeId ID of the record being saved.
     * @return bool True if the username is taken by another record.
     */
    public static function isPortalUsernameTaken($username, $excludeModule = '', $excludeId = '')
    {
        global $db;
        if (empty($username)) return false;
        $uname = $db->quoted($username);
        $excludeIdQ = $db->quoted($excludeId);
        $excludeClause = '';
        if ($excludeModule === 'Contacts' && !empty($excludeId)) {
            $excludeClause = " AND c.id != $excludeIdQ";
        } elseif ($excludeModule === 'Accounts' && !empty($excludeId)) {
            $excludeClause = " AND a.id != $excludeIdQ";
        }
        $result = $db->limitQuery("SELECT c.id FROM contacts c WHERE c.deleted=0 AND c.stic_portal_username=$uname$excludeClause", 0, 1);
        if ($db->fetchByAssoc($result)) return true;
        $excludeClause2 = '';
        if ($excludeModule === 'Accounts' && !empty($excludeId)) {
            $excludeClause2 = " AND a.id != $excludeIdQ";
        } elseif ($excludeModule === 'Contacts' && !empty($excludeId)) {
            $excludeClause2 = " AND a.id != $excludeIdQ";
        }
        $result = $db->limitQuery("SELECT a.id FROM accounts a WHERE a.deleted=0 AND a.stic_portal_username=$uname$excludeClause2", 0, 1);
        if ($db->fetchByAssoc($result)) return true;
        return false;
    }

    // ── Lockout ──────────────────────────────────────────────────

    /**
 * Check if the user's account is locked due to too many failed attempts.
     *
 * @param SugarBean $bean
     * @return array ['locked' => bool, 'remaining_seconds' => int]
     */
    public static function checkLockout($bean)
    {
        $locked = $bean->stic_portal_locked_until;
        if (!empty($locked) && $locked !== '0000-00-00 00:00:00') {
            $lockDate = self::td()->fromDb($locked);
            if (!empty($lockDate)) {
                $ts = $lockDate->getTimestamp();
                if ($ts > time()) {
                    return array('locked' => true, 'remaining_seconds' => $ts - time());
                }
            }
        }
        return array('locked' => false, 'remaining_seconds' => 0);
    }

    /**
 * Record a failed login attempt. Locks the account if the threshold is reached.
     *
 * @param SugarBean $bean
     * @param string $ipAddress
     */
    public static function recordFailedAttempt($bean, $ipAddress = '')
    {
        $GLOBALS['log']->debug(__METHOD__ . " - Recording failed attempt for {$bean->stic_portal_username} ({$bean->id}), IP: $ipAddress");
        global $db;
        $maxAttempts = (int)SticPortalConfigUtils::get('PORTAL_MAX_FAILED_ATTEMPTS', 5);
        $lockMins    = (int)SticPortalConfigUtils::get('PORTAL_LOCKOUT_DURATION_MINUTES', 30);

        // Atomic server-side increment: concurrent failed logins must never
        // lose attempts by racing over a stale bean value.
        $table = ($bean->module_name === 'Accounts') ? 'accounts' : 'contacts';
        // COALESCE: legacy rows created the column as NULL (int DEFAULT NULL)
        // and NULL + 1 stays NULL in MariaDB, leaving the lockout inoperative.
        $db->query("UPDATE $table SET stic_portal_failed_attempts = COALESCE(stic_portal_failed_attempts, 0) + 1 WHERE id = " . $db->quoted($bean->id));
        $newCount = (int)$db->getOne("SELECT stic_portal_failed_attempts FROM $table WHERE id = " . $db->quoted($bean->id));
        $bean->stic_portal_failed_attempts = $newCount;

        // Lock (and notify) exactly when the threshold is reached: the atomic
        // UPDATE only takes the lock once, so parallel requests cannot send
        // duplicate notifications for the same threshold crossing.
        $lockedNow = false;
        if ($newCount >= $maxAttempts) {
            $until = self::futureDb($lockMins * 60);
            // The condition matches a free OR expired lock: the lock must
            // re-arm after the previous window expires (and notify again),
            // while an active lock deduplicates the notification. UTC because
            // futureDb() writes UTC datetimes.
            $res = $db->query("UPDATE $table SET stic_portal_locked_until = " . $db->quoted($until)
                . " WHERE id = " . $db->quoted($bean->id)
                . " AND (stic_portal_locked_until IS NULL OR stic_portal_locked_until = '' OR stic_portal_locked_until < UTC_TIMESTAMP())");
            $bean->stic_portal_locked_until = $until;
            if ($db->getAffectedRowCount($res) === 1) {
                self::sendSecurityNotification($bean, 'account_locked');
                $GLOBALS['log']->info(__METHOD__ . " - Account locked: {$bean->stic_portal_username}");
            }
            $lockedNow = true;
        }
        if ($ipAddress) {
            self::recordIpFailedAttempt($ipAddress);
        }
        return $lockedNow;
    }

    public static function resetFailedAttempts($bean)
    {
        $bean->stic_portal_failed_attempts = 0;
        $bean->stic_portal_locked_until = '';
        $bean->save();
    }

    // ── IP lockout ─────────────────────────────────────
    public static function isIpLocked($ipAddress)
    {
        global $db;
        $ip = $db->quoted($ipAddress);
        $result = $db->limitQuery("SELECT locked_until FROM stic_portal_login_attempts WHERE ip_address=$ip AND deleted=0", 0, 1);
        $row = $db->fetchByAssoc($result);
        if ($row && !empty($row['locked_until'])) {
            $lockDate = self::td()->fromDb($row['locked_until']);
            if (!empty($lockDate) && $lockDate->getTimestamp() > time()) {
                return true;
            }
        }
        return false;
    }

    public static function recordIpFailedAttempt($ipAddress)
    {
        global $db;
        $max = (int)SticPortalConfigUtils::get('PORTAL_MAX_FAILED_ATTEMPTS', 5);
        $lockMins = (int)SticPortalConfigUtils::get('PORTAL_LOCKOUT_DURATION_MINUTES', 30);
        $ip = $db->quoted($ipAddress);
        $result = $db->limitQuery("SELECT id, failed_attempts, locked_until FROM stic_portal_login_attempts WHERE ip_address=$ip AND deleted=0", 0, 1);
        $existing = $db->fetchByAssoc($result);
        $now = self::nowDb();
        if ($existing) {
            // A stale counter must never relock the IP on its first new failure once the previous lock expired.
            $lockExpired = !empty($existing['locked_until']) && strtotime($existing['locked_until']) < time();
            $newCount = $lockExpired ? 1 : (int)$existing['failed_attempts'] + 1;
            // Atomic increment
            $db->query("UPDATE stic_portal_login_attempts SET failed_attempts=$newCount, last_attempt=" . $db->quoted($now) . ", date_modified=" . $db->quoted($now) . " WHERE id=" . $db->quoted($existing['id']));
            if ($newCount >= $max) {
                $until = self::futureDb($lockMins * 60);
                $db->query("UPDATE stic_portal_login_attempts SET locked_until=" . $db->quoted($until) . " WHERE id=" . $db->quoted($existing['id']));
            }
        } else {
            $id = create_guid();
            $db->query("INSERT INTO stic_portal_login_attempts (id, ip_address, failed_attempts, last_attempt, date_entered, date_modified, deleted) VALUES ("
                . $db->quoted($id) . ", $ip, 1, " . $db->quoted($now) . ", " . $db->quoted($now) . ", " . $db->quoted($now) . ", 0)"
                . " ON DUPLICATE KEY UPDATE failed_attempts = failed_attempts + 1, last_attempt = VALUES(last_attempt)");
        }
    }

    /**
 * Clear the per-IP failure counter after a successful login so a shared
     * NAT office is not progressively poisoned by its own past errors
     *.
     * @param string $ipAddress
     */
    public static function resetIpFailedAttempts($ipAddress)
    {
        if (empty($ipAddress)) return;
        global $db;
        $db->query("DELETE FROM stic_portal_login_attempts WHERE ip_address=" . $db->quoted($ipAddress));
    }

    // ── Remember me ────────────────────────────────────
    public static function generateRememberToken($bean)
    {
        $rawToken = bin2hex(random_bytes(32));
        $days = (int)SticPortalConfigUtils::get('PORTAL_REMEMBER_ME_DAYS', 30);
        $expire = time() + $days * 86400;
        $bean->stic_portal_remember_token = hash('sha256', $rawToken) . ':' . $expire;
        $bean->new_with_id = false;
        $bean->process_save_dates = false;
        $bean->save();
        self::setRememberCookie($rawToken, $expire);
        return $rawToken;
    }

    /**
 * Set/clear the portal_remember cookie with consistent, secure flags.
     */
    public static function setRememberCookie($value, $expire = 0)
    {
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (!empty($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
        $options = array(
            'expires'  => $expire,
            'path'     => '/',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        );
        setcookie('portal_remember', $value, $options);
    }

    public static function validateRememberToken($cookieToken)
    {
        global $db;

        if (empty($cookieToken)) {
            return null;
        }
        $hashed = hash('sha256', $cookieToken);
        // stored format: '<hash>:<expiry_timestamp>'
        $result = $db->limitQuery("SELECT c.id, c.stic_portal_remember_token FROM contacts c WHERE c.deleted=0 AND c.stic_portal_enabled=1 AND c.stic_portal_remember_token LIKE " . $db->quoted($hashed . ':%'), 0, 1);
        $row = $db->fetchByAssoc($result);
        if ($row) {
            $parts = explode(':', $row['stic_portal_remember_token']);
            $expiry = isset($parts[1]) ? (int) $parts[1] : 0;
            if ($expiry > 0 && $expiry < time()) {
                // expired remember-me: clear it
                $bean = BeanFactory::getBean('Contacts', $row['id']);
                if ($bean && $bean->id) self::clearRememberToken($bean);
                return null;
            }
            $bean = BeanFactory::getBean('Contacts', $row['id']);
            if ($bean && $bean->id) {
                $lockout = self::checkLockout($bean);
                if ($lockout['locked']) return null;
                if (self::isIpLocked($_SERVER['REMOTE_ADDR'] ?? '')) return null;
                self::generateRememberToken($bean);
                return array('bean' => $bean, 'type' => 'Contact');
            }
        }
        $result = $db->limitQuery("SELECT a.id, a.stic_portal_remember_token FROM accounts a WHERE a.deleted=0 AND a.stic_portal_enabled=1 AND a.stic_portal_remember_token LIKE " . $db->quoted($hashed . ':%'), 0, 1);
        $row = $db->fetchByAssoc($result);
        if ($row) {
            $parts = explode(':', $row['stic_portal_remember_token']);
            $expiry = isset($parts[1]) ? (int) $parts[1] : 0;
            if ($expiry > 0 && $expiry < time()) {
                $bean = BeanFactory::getBean('Accounts', $row['id']);
                if ($bean && $bean->id) self::clearRememberToken($bean);
                return null;
            }
            $bean = BeanFactory::getBean('Accounts', $row['id']);
            if ($bean && $bean->id) {
                $lockout = self::checkLockout($bean);
                if ($lockout['locked']) return null;
                if (self::isIpLocked($_SERVER['REMOTE_ADDR'] ?? '')) return null;
                self::generateRememberToken($bean);
                return array('bean' => $bean, 'type' => 'Account');
            }
        }
        return null;
    }

    public static function clearRememberToken($bean)
    {
        if (!$bean) return;
        $bean->stic_portal_remember_token = '';
        $bean->save();
        self::setRememberCookie('', time() - 3600);
    }

    // ── Password policies ──────────────────────────────

    /**
 * Validate a plaintext password against configured policies.
     *
 * @param string $password Plaintext password to check.
     * @return string[] List of violation messages (empty if valid).
     */
    public static function validatePasswordPolicy($password)
    {
        $violations = array();
        $minLen = (int)SticPortalConfigUtils::get('PORTAL_PASSWORD_MIN_LENGTH', 8);
        if (strlen($password) < $minLen) {
            $violations[] = sprintf(translate('LBL_PORTAL_MSG_POLICY_MINLEN', 'Administration'), $minLen);
        }
        // bcrypt silently truncates input at 72 bytes; reject longer passwords
        // to avoid two different passwords mapping to the same hash.
        if (strlen($password) > 72) {
            $violations[] = translate('LBL_PORTAL_MSG_POLICY_MAXLEN', 'Administration');
        }
        if (SticPortalConfigUtils::get('PORTAL_PASSWORD_REQUIRE_UPPER', '0') === '1' && !preg_match('/[A-Z]/', $password)) {
            $violations[] = translate('LBL_PORTAL_MSG_POLICY_UPPER', 'Administration');
        }
        if (SticPortalConfigUtils::get('PORTAL_PASSWORD_REQUIRE_LOWER', '0') === '1' && !preg_match('/[a-z]/', $password)) {
            $violations[] = translate('LBL_PORTAL_MSG_POLICY_LOWER', 'Administration');
        }
        if (SticPortalConfigUtils::get('PORTAL_PASSWORD_REQUIRE_NUMBER', '0') === '1' && !preg_match('/[0-9]/', $password)) {
            $violations[] = translate('LBL_PORTAL_MSG_POLICY_NUMBER', 'Administration');
        }
        if (SticPortalConfigUtils::get('PORTAL_PASSWORD_REQUIRE_SPECIAL', '0') === '1' && !preg_match('/[^A-Za-z0-9]/', $password)) {
            $violations[] = translate('LBL_PORTAL_MSG_POLICY_SPECIAL', 'Administration');
        }
        return $violations;
    }

    // ── Password history ──────────────────────────────
    public static function archivePasswordHistory($bean, $oldHash)
    {
        $count = (int)SticPortalConfigUtils::get('PORTAL_PASSWORD_HISTORY_COUNT', 0);
        if ($count <= 0 || empty($oldHash)) {
            return;
        }
        global $db;
        $id = create_guid();
        $now = self::nowDb();
        $db->query("INSERT INTO stic_portal_password_history (id, parent_id, parent_type, password_hash, date_entered, date_modified, deleted) VALUES (" . $db->quoted($id) . ", " . $db->quoted($bean->id) . ", " . $db->quoted($bean->module_name) . ", " . $db->quoted($oldHash) . ", " . $db->quoted($now) . ", " . $db->quoted($now) . ", 0)");
        // MySQL/MariaDB do not support OFFSET in DELETE — keep the newest $keep
        // hashes (subquery) and remove any older row not in that set.
        $keep = max(0, $count);
        $db->query(
            "DELETE h FROM stic_portal_password_history h"
            . " LEFT JOIN (SELECT id FROM stic_portal_password_history WHERE parent_id=" . $db->quoted($bean->id)
            . " AND parent_type=" . $db->quoted($bean->module_name) . " AND deleted=0"
            . " ORDER BY date_entered DESC LIMIT $keep) keep_rows ON keep_rows.id = h.id"
            . " WHERE h.parent_id=" . $db->quoted($bean->id)
            . " AND h.parent_type=" . $db->quoted($bean->module_name)
            . " AND h.deleted=0 AND keep_rows.id IS NULL"
        );
    }

    public static function isPasswordInHistory($bean, $plainPassword)
    {
        $count = (int)SticPortalConfigUtils::get('PORTAL_PASSWORD_HISTORY_COUNT', 0);
        if ($count <= 0) return false;
        global $db;
        $result = $db->query("SELECT password_hash FROM stic_portal_password_history WHERE parent_id=" . $db->quoted($bean->id) . " AND parent_type=" . $db->quoted($bean->module_name) . " AND deleted=0 ORDER BY date_entered DESC LIMIT $count");
        while ($row = $db->fetchByAssoc($result)) {
            if (password_verify($plainPassword, $row['password_hash'])) return true;
        }
        return false;
    }

    // ── Password expiration ───────────────────────────
    public static function isPasswordExpired($bean)
    {
        $expires = $bean->stic_portal_password_expires;
        if (empty($expires) || $expires === '0000-00-00 00:00:00' || $expires === '0000-00-00') {
            return false;
        }
        $expireDate = self::td()->fromDb($expires);
        return (!empty($expireDate) && $expireDate->getTimestamp() <= time());
    }

    public static function setPasswordExpiration($bean)
    {
        $days = (int)SticPortalConfigUtils::get('PORTAL_PASSWORD_EXPIRATION_DAYS', 0);
        if ($days > 0) {
            $bean->stic_portal_password_expires = self::futureDb($days * 86400);
        } else {
            $bean->stic_portal_password_expires = '';
        }
    }

    // ── Password reset ────────────────────────────────
    public static function generateResetToken($bean)
    {
        $rawToken = bin2hex(random_bytes(32));
        $bean->stic_portal_reset_token = hash('sha256', $rawToken);
        $bean->stic_portal_reset_expires = self::futureDb(3600);
        $bean->save();
        return $rawToken;
    }

    public static function validateResetToken($token, $recordId)
    {
        if (empty($token) || empty($recordId)) {
            $GLOBALS['log']->debug(__METHOD__ . " - Empty token or recordId");
            return null;
        }
        global $db;
        $hashed = $db->quoted(hash('sha256', $token));
        $id = $db->quoted($recordId);
        $result = $db->limitQuery("SELECT c.id FROM contacts c WHERE c.id=$id AND c.deleted=0 AND c.stic_portal_reset_token=$hashed AND c.stic_portal_reset_expires > UTC_TIMESTAMP()", 0, 1);
        $row = $db->fetchByAssoc($result);
        if ($row) {
            $GLOBALS['log']->debug(__METHOD__ . " - Valid reset token for Contact: {$row['id']}");
            return array('bean' => BeanFactory::getBean('Contacts', $row['id']), 'type' => 'Contact');
        }
        $result = $db->limitQuery("SELECT a.id FROM accounts a WHERE a.id=$id AND a.deleted=0 AND a.stic_portal_reset_token=$hashed AND a.stic_portal_reset_expires > UTC_TIMESTAMP()", 0, 1);
        $row = $db->fetchByAssoc($result);
        if ($row) {
            $GLOBALS['log']->debug(__METHOD__ . " - Valid reset token for Account: {$row['id']}");
            return array('bean' => BeanFactory::getBean('Accounts', $row['id']), 'type' => 'Account');
        }
        $GLOBALS['log']->debug(__METHOD__ . " - Invalid or expired reset token");
        return null;
    }

    public static function clearResetToken($bean)
    {
        $bean->stic_portal_reset_token = '';
        $bean->stic_portal_reset_expires = '';
        $bean->save();
    }

    // ── Magic link ────────────────────────────────────
    /**
 * Query string (client_id / redirect_uri / state) to embed in a magic
     * link when the request came from an OAuth app. The pair is validated
     * exactly like the login page does: the client must be a portal client
     * and the redirect must match its registered URL; anything else returns
     * an empty string (plain magic link, no app redirect).
     *
 * @param string $clientId OAuth2 client id.
     * @param string $redirectUri Redirect URI presented by the app.
     * @param string $state OAuth state to preserve.
     * @return array{query: string, client_name: string} Query string ('' when the
     *         context is not valid) and the app name for $portal_app_name.
     */
    private static function validatedMagicLinkOauthQuery($clientId, $redirectUri, $state, $codeChallenge = '', $codeChallengeMethod = 'S256')
    {
        if ((string)$clientId === '' || (string)$redirectUri === '') return array('query' => '', 'client_name' => '');
        $client = BeanFactory::getBean('OAuth2Clients', $clientId);
        $registeredUrl = $client->redirect_url ?? '';
        $valid = $client && $client->id && $client->deleted != 1
            && $client->allowed_grant_type === 'portal_authorization_code'
            && !empty($registeredUrl) && $redirectUri === $registeredUrl;
        if (!$valid) {
            $GLOBALS['log']->warning(__METHOD__ . ' - Magic link requested with invalid OAuth context; generating a plain one');
            return array('query' => '', 'client_name' => '');
        }
        $query = 'client_id=' . urlencode($clientId) . '&redirect_uri=' . urlencode($redirectUri);
        if ((string)$state !== '') $query .= '&state=' . urlencode($state);
        if ((string)$codeChallenge !== '' && preg_match('/^[A-Za-z0-9_-]{43,128}$/', (string)$codeChallenge)) {
            $query .= '&code_challenge=' . urlencode($codeChallenge) . '&code_challenge_method=S256';
        }
        // The client name feeds $portal_app_name so the email can name the
        // application the link will send the user back to.
        return array('query' => $query, 'client_name' => (string) $client->name);
    }

    public static function generateMagicLinkToken($bean, $oauthClientId = '', $oauthRedirectUri = '', $oauthState = '', $oauthCodeChallenge = '')
    {
        $rawToken = bin2hex(random_bytes(32));
        $bean->stic_portal_magic_token = hash('sha256', $rawToken);
        $mins = (int)SticPortalConfigUtils::get('PORTAL_MAGIC_LINK_EXP_MIN', 15);
        $bean->stic_portal_magic_expires = self::futureDb($mins * 60);
        $bean->save();
        self::sendMagicLinkEmail($bean, $rawToken, $oauthClientId, $oauthRedirectUri, $oauthState, $oauthCodeChallenge);
        return $rawToken;
    }

    public static function validateMagicLinkToken($token, $recordId)
    {
        if (empty($token) || empty($recordId)) return null;
        global $db;
        $hashed = $db->quoted(hash('sha256', $token));
        $id = $db->quoted($recordId);
        // Validation is side-effect free: the token is consumed atomically
        // by MagicLogin on the actual POST. Consuming it
        // here would break the interstitial flow — the GET renders the
        // confirmation page and the POST validates the same token again.
        $result = $db->limitQuery("SELECT c.id FROM contacts c WHERE c.id=$id AND c.deleted=0 AND c.stic_portal_magic_token=$hashed AND c.stic_portal_magic_expires > UTC_TIMESTAMP()", 0, 1);
        $row = $db->fetchByAssoc($result);
        if ($row) {
            return array('bean' => BeanFactory::getBean('Contacts', $row['id']), 'type' => 'Contact');
        }
        $result = $db->limitQuery("SELECT a.id FROM accounts a WHERE a.id=$id AND a.deleted=0 AND a.stic_portal_magic_token=$hashed AND a.stic_portal_magic_expires > UTC_TIMESTAMP()", 0, 1);
        $row = $db->fetchByAssoc($result);
        if ($row) {
            return array('bean' => BeanFactory::getBean('Accounts', $row['id']), 'type' => 'Account');
        }
        return null;
    }

    /**
 * Return the HTML body of a configured EmailTemplate.
     *
 * Supports templates that only define the plain-text `body` (body_html empty):
     * in that case the text is returned as HTML with its newlines converted to <br>.
     * Returns '' when the template has no usable body at all.
     *
 * @param EmailTemplate $tmpl
     * @return string
     */
    public static function getTemplateBodyHtml($tmpl)
    {
        $html = html_entity_decode((string)$tmpl->body_html, ENT_QUOTES);
        if (trim($html) !== '') {
            return $html;
        }
        return nl2br(html_entity_decode((string)$tmpl->body, ENT_QUOTES));
    }

    /**
 * Email-template variable parser for portal emails.
     *
 * - Record variables ($contact_first_name, $account_name, ...) go through the
     *  core SinergiaCRM/SuiteCRM parser (EmailTemplate::parse_email_template)
     *  given the record and its module. This means ANY field of the record —
     *  present now or added later — can be referenced from the email templates
     *  with the standard SinergiaCRM template syntax ($contact_<field> /
     *  $account_<field>, no braces).
     * - Portal-only variables (they do not exist in any module, so the standard
     *  parser cannot resolve them) are replaced manually, right after the
     *  parser runs. They must be listed in the $portalVars map passed by every
     *  caller:
     *  $portal_title, $portal_app_name, $portal_address, $portal_login_url,
     *  $portal_reset_link, $portal_magic_link, $notification_time, $notification_ip,
     *  $notification_ua, $notification_event
     *  Record variables already include the natural name fields resolved by the
     *  parser itself: $contact_full_name (Contacts) and $account_name (Accounts).
     *  When a new portal variable is added: add its str_replace pair here,
     *  document it in the module help text (custom/Extension/modules/
     *  Administration/Ext/Language) and in the wiki.
     *
 * @param string $string     Raw template (subject/body, may contain both variable groups)
     * @param SugarBean $bean       Record the email refers to (Contact or Account)
     * @param array $portalVars Internal portal replacements [$token => $value] (values may contain HTML)
     * @return string Parsed string
     */
    /**
     * The standard $portal_* variables every portal email template may use.
     * Centralized so no sender forgets one (the reset email shipped without
     * $portal_app_name and users received the raw placeholder).
     *
     * @param SugarBean $bean    Contact/Account the email is about.
     * @param string    $appName Target app name (defaults to the portal title).
     * @return array '$portal_x' => value
     */
    public static function getStandardPortalVars($bean, $appName = '')
    {
        $title = SticPortalConfigUtils::get('PORTAL_TITLE', 'SinergiaCRM Portal');
        return array(
            '$portal_address'  => SticPortalConfigUtils::getPortalUrl(),
            '$portal_title'    => $title,
            '$portal_app_name' => (!empty($appName)) ? (string) $appName : $title,
        );
    }

    public static function parsePortalTemplate($string, $bean, array $portalVars = array())
    {
        $string = (string)$string;
        // Protect portal variables from the core template parser (which would
        // try to resolve \$portal_app_name etc. as bean fields and replace them
        // with null). Substitute them with unique placeholders first, parse
        // record macros, then restore the real values (review: unresolved \$portal_app_name).
        $placeholders = array();
        foreach ($portalVars as $k => $v) {
            $ph = '##PORTAL_VAR_' . md5($k) . '##';
            $placeholders[$k] = $ph;
            $string = str_replace(array($k, '{' . $k . '}'), $ph, $string);
        }

        if (!empty($bean->module_name)) {
            $emailTemplate = BeanFactory::newBean('EmailTemplates');
            $macroNv = array();
            $parsed = $emailTemplate->parse_email_template(array('body' => $string), $bean->module_name, $bean, $macroNv);
            $string = !empty($parsed['body']) ? $parsed['body'] : '';
        }

        // Restore portal variable values
        foreach ($portalVars as $k => $v) {
            $string = str_replace($placeholders[$k], $v, $string);
        }
        // Safety net: report unresolved portal variables (a sender forgot one)
        // without hiding them from the tests, which assert the actual emails.
        if (preg_match_all('/\$portal_[a-z_]+/', $string, $m)) {
            $GLOBALS['log']->error(__METHOD__ . ' - Unresolved portal variables in email: ' . implode(', ', array_unique($m[0])));
        }
        return $string;
    }

    public static function sendMagicLinkEmail($bean, $rawToken, $oauthClientId = '', $oauthRedirectUri = '', $oauthState = '', $oauthCodeChallenge = '')
    {
        $templateId = SticPortalConfigUtils::get('PORTAL_TMPL_MAGIC', '');
        if (empty($templateId)) {
            $GLOBALS['log']->error(__METHOD__ . ' - PORTAL_TMPL_MAGIC is not configured; magic link email NOT sent to ' . $bean->stic_portal_username);
            return false;
        }
        $tpl = BeanFactory::getBean('EmailTemplates', $templateId);
        if (!$tpl || !$tpl->id) {
            $GLOBALS['log']->error(__METHOD__ . " - Magic link template [$templateId] does not exist; magic link email NOT sent to " . $bean->stic_portal_username);
            return false;
        }
        $to = self::getPrimaryEmail($bean);
        if (empty($to)) return false;
        $link = SticPortalConfigUtils::getPortalUrl();
        $link .= '/index.php?entryPoint=sticPortalMagicLogin&token=' . urlencode($rawToken) . '&id=' . urlencode($bean->id);
        // A magic link requested from an OAuth app carries the app context, so
        // clicking it continues the authorization back to that app (same
        // behavior as password and remember-me logins). Only validated
        // contexts (portal client + registered redirect) are embedded, and
        // only then does $portal_app_name name the app (portal title otherwise).
        $oauth = self::validatedMagicLinkOauthQuery($oauthClientId, $oauthRedirectUri, $oauthState, $oauthCodeChallenge);
        if ($oauth['query'] !== '') $link .= '&' . $oauth['query'];
        // Portal variables are parsed manually; record variables go through the
        // SinergiaCRM template parser (see parsePortalTemplate()).
        $portalVars = self::getStandardPortalVars($bean, $oauth['client_name']) + array(
            '$portal_magic_link' => $link,
        );
        $tpl->subject    = html_entity_decode($tpl->subject, ENT_QUOTES);
        $tpl->body       = html_entity_decode($tpl->body, ENT_QUOTES);
        $tpl->body_html  = html_entity_decode($tpl->body_html, ENT_QUOTES);
        $tpl->subject    = self::parsePortalTemplate($tpl->subject, $bean, $portalVars);
        $tpl->body       = self::parsePortalTemplate($tpl->body, $bean, $portalVars);
        $tpl->body_html  = self::parsePortalTemplate($tpl->body_html, $bean, $portalVars);
        // Canonical portal sender (ActionsUtils::sendMail): outbound account
        // resolution, SMTP diagnostics and token-redacted failure log.
        require_once 'SticInclude/Portal/ActionsUtils.php';
        $bodyHtml = !empty($tpl->body_html) ? $tpl->body_html : $tpl->body;
        $sent = SticPortalActionsUtils::sendMail(
            $tpl->subject, $bodyHtml, array($to), array(), array(),
            array('to_name' => self::getRecipientName($bean), 'from_name' => SticPortalConfigUtils::get('PORTAL_TITLE', 'SinergiaCRM Portal'))
        );
        if ($sent) {
            // Archive in the record's History so every portal email is related
            // to its Contact/Account (tokens are redacted by the archiver).
            SticPortalActionsUtils::archiveSentEmail($bean, $tpl->subject, $bodyHtml, array($to));
        }
        return $sent;
    }

    // ── Session management ────────────────────────────
    // The portal shares the PHP session store with the CRM (same PHPSESSID
    // when both are used in the same browser). Portal keys are namespaced with
    // the portal_ prefix and the session id is rotated on login/logout, but the
    // session as a whole is never destroyed from the portal: destroying it
    // would silently log out a CRM user.

    /** Portal-prefixed session keys managed by create/destroyPortalSession(). */
    private static function portalSessionKeys()
    {
        return array('portal_user_id', 'portal_user_type', 'portal_username', 'portal_last_activity',
            'portal_login_time', 'portal_ip', 'portal_ua', 'portal_pending_oauth');
    }

    public static function createPortalSession($bean, $type)
    {
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        // Drop any portal state from a previous portal user (anti-fixation and
        // user switch) without touching the CRM's session keys.
        foreach (self::portalSessionKeys() as $k) {
            unset($_SESSION[$k]);
        }
        session_regenerate_id(true);
        $_SESSION['portal_user_type'] = $type;
        $_SESSION['portal_user_id'] = $bean->id;
        $_SESSION['portal_username'] = $bean->stic_portal_username;
        $_SESSION['portal_last_activity'] = time();
        $_SESSION['portal_login_time'] = time();
        $_SESSION['portal_ip'] = $_SERVER['REMOTE_ADDR'] ?? '';
        $_SESSION['portal_ua'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $bean->stic_portal_session_id = session_id();
        $bean->stic_portal_last_login = self::nowDb();
        $bean->save();
        // Housekeeping: expire audit/attempts/magic-window rows whenever a
        // portal session is created (cheap, date-indexed deletes).
        require_once 'SticInclude/Portal/ConfigUtils.php';
        SticPortalConfigUtils::purgeOldAudit();
    }

    public static function destroyPortalSession($bean = null)
    {
        if ($bean) {
            $bean->stic_portal_session_id = '';
            $bean->save();
            self::clearRememberToken($bean);
        }
        // Clear only the portal keys and rotate the id: the PHP session is
        // shared with the CRM and must survive a portal logout.
        foreach (self::portalSessionKeys() as $k) {
            unset($_SESSION[$k]);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function validatePortalSession()
    {
        if (empty($_SESSION['portal_user_id'])) return null;
        $timeout = (int)SticPortalConfigUtils::get('PORTAL_SESSION_TIMEOUT_MINUTES', 60);
        if ($timeout > 0 && isset($_SESSION['portal_last_activity']) && time() - (int)$_SESSION['portal_last_activity'] > $timeout * 60) {
            self::destroyPortalSession();
            return null;
        }
        $_SESSION['portal_last_activity'] = time();
        if (empty($_SESSION['portal_user_type']) || empty($_SESSION['portal_user_id'])) return null;
        $bean = BeanFactory::getBean($_SESSION['portal_user_type'] . 's', $_SESSION['portal_user_id']);
        if (!$bean || !$bean->id || !$bean->stic_portal_enabled) return null;
        // Global session invalidation (clearAllSessions) — works even with
        // concurrent sessions enabled.
        $invalidatedAt = (int) SticPortalConfigUtils::get('PORTAL_SESSIONS_INVALIDATED_AT', '0');
        if ($invalidatedAt > 0 && isset($_SESSION['portal_login_time']) && (int)$_SESSION['portal_login_time'] < $invalidatedAt) {
            self::destroyPortalSession();
            return null;
        }
        // Single-session enforcement unless the admin explicitly allows concurrent sessions
        $allowConcurrent = SticPortalConfigUtils::get('PORTAL_ALLOW_CONCURRENT_SESSIONS', '0') === '1';
        if (!$allowConcurrent && $bean->stic_portal_session_id !== session_id()) return null;
        return $bean;
    }

    // ── Full authentication ───────────────────────────

    /**
 * Full authentication flow: user lookup → lockout check → password verify →
     * session creation. Returns a result array with success/error info.
     *
 * @param string $username Portal username.
     * @param string $password Plaintext password.
     * @param bool $remember Whether to generate a remember-me token.
     * @param string $ipAddress Client IP for lockout tracking.
     * @return array See method body for structure.
     */
    public static function authenticate($username, $password, $remember = false, $ipAddress = '', $oauthClientId = '', $oauthClientName = '')
    {
        $GLOBALS['log']->debug(__METHOD__ . " - Authenticating user: $username from IP: $ipAddress");

        // The IP lock is checked before any user lookup: locked sources get no
        // per-user timing or audit differences at all, and unknown usernames
        // from a locked IP do not reveal whether the account exists.
        if (self::isIpLocked($ipAddress)) {
            self::recordLoginAudit(null, null, $username, $ipAddress, $_SERVER['HTTP_USER_AGENT'] ?? '', false, 'ip_locked', 'pwd_login', $oauthClientId, $oauthClientName);
            $GLOBALS['log']->info(__METHOD__ . " - IP locked: $ipAddress");
            return array('success' => false, 'error_code' => 'ip_locked', 'error' => translate('LBL_PORTAL_MSG_IP_LOCKED', 'Administration'));
        }

        $result = self::getPortalUserByUsername($username);
        if (!$result) {
            // Timing equalization: burn one bcrypt verification against a
            // constant dummy hash so an unknown username costs the same as a
            // wrong password (no user enumeration through response times).
            password_verify($password, '$2y$12$usesomesillystringfore7hnbRanHxScePwWCq2mB1o3pXjVTmazC');
            // Unknown usernames still count towards the shared per-IP lockout
            // (credential stuffing must not enjoy a free pass on fake names).
            self::recordIpFailedAttempt($ipAddress);
            self::recordLoginAudit(null, null, $username, $ipAddress, $_SERVER['HTTP_USER_AGENT'] ?? '', false, 'not_found', 'pwd_login', $oauthClientId, $oauthClientName);
            $GLOBALS['log']->info(__METHOD__ . " - User not found: $username");
            return array('success' => false, 'error_code' => 'invalid_credentials', 'error' => translate('LBL_PORTAL_MSG_INVALID_CREDENTIALS', 'Administration'));
        }
        $bean = $result['bean'];
        $type = $result['type'];
        $lockout = self::checkLockout($bean);
        if ($lockout['locked']) {
            $mins = max(1, ceil($lockout['remaining_seconds'] / 60));
            self::recordLoginAudit($bean, $type, $username, $ipAddress, $_SERVER['HTTP_USER_AGENT'] ?? '', false, 'locked_out', 'pwd_login', $oauthClientId, $oauthClientName);
            $GLOBALS['log']->info(__METHOD__ . " - Account locked: $username, remaining: {$mins}min");
            return array('success' => false, 'error_code' => 'locked', 'error' => sprintf(translate('LBL_PORTAL_MSG_ACCOUNT_LOCKED_RETRY', 'Administration'), $mins));
        }
        if (!self::verifyPassword($password, $bean->stic_portal_hashed)) {
            $GLOBALS['log']->error(__METHOD__ . " - Password verification FAILED for: $username, stored hash length=" . strlen($bean->stic_portal_hashed ?? ''));
            $lockedNow = self::recordFailedAttempt($bean, $ipAddress);
            self::recordLoginAudit($bean, $type, $username, $ipAddress, $_SERVER['HTTP_USER_AGENT'] ?? '', false, 'invalid_credentials', 'pwd_login', $oauthClientId, $oauthClientName);
            $GLOBALS['log']->info(__METHOD__ . " - Invalid password for: $username");
            if ($lockedNow) {
                // The lock (and its notification email) was triggered by this very
                // attempt: report it now instead of showing "Invalid credentials"
                // and deferring the lockout message to the next attempt.
                return array('success' => false, 'error_code' => 'locked', 'error' => translate('LBL_PORTAL_MSG_ACCOUNT_LOCKED_RETRY', 'Administration'));
            }
            return array('success' => false, 'error_code' => 'invalid_credentials', 'error' => translate('LBL_PORTAL_MSG_INVALID_CREDENTIALS', 'Administration'));
        }
        $GLOBALS['log']->info(__METHOD__ . " - Password verification PASSED for: $username");
        if (self::needsRehash($bean->stic_portal_hashed)) {
            $bean->stic_portal_hashed = self::hashPassword($password);
            $bean->save();
            $GLOBALS['log']->debug(__METHOD__ . " - Rehashed password for: $username");
        }
        self::resetFailedAttempts($bean);
        // Successful login: also clear the shared per-IP failure counter
        self::resetIpFailedAttempts($ipAddress);
        self::recordLoginAudit($bean, $type, $username, $ipAddress, $_SERVER['HTTP_USER_AGENT'] ?? '', true, null, 'pwd_login', $oauthClientId, $oauthClientName);
        self::sendSecurityNotification($bean, 'new_login');
        $mustChange = ($bean->stic_portal_force_pw_change || self::isPasswordExpired($bean));
        if ($remember) self::generateRememberToken($bean);
        self::createPortalSession($bean, $type);
        $GLOBALS['log']->info(__METHOD__ . " - Login successful: $username ({$type})");
        return array('success' => true, 'bean' => $bean, 'type' => $type, 'must_change_password' => $mustChange);
    }

    // ── Before-save logic hook ────────────────────────

    /**
 * Called by the before_save logic hook. If stic_portal_hashed contains
     * a plaintext password (len &lt; 60, not bcrypt format), validates policy,
     * checks history, hashes it, and clears any active reset token.
     *
 * If the value is already a bcrypt hash, skips re-hashing (guards against
     * double-hash when processBeforeSave fires multiple times).
     *
 * On every real password change, ends the user's open sessions and
     * remember-me token (invalidatePortalSessions) so they must log in again
     * with the new password.
     *
 * @param SugarBean $bean
     * @throws RuntimeException If policy or history validation fails.
     */
    public static function processBeforeSave($bean)
    {
        $logPrefix = __METHOD__ . "({$bean->module_dir}:{$bean->id}): ";
        $GLOBALS['log']->debug($logPrefix . 'entered, hash present=' . (!empty($bean->stic_portal_hashed) ? 'yes(' . strlen($bean->stic_portal_hashed) . ')' : 'no'));

        // Uniqueness check for portal username
        if (!empty($bean->stic_portal_username) && isset($bean->fetched_row['stic_portal_username']) && $bean->stic_portal_username !== $bean->fetched_row['stic_portal_username']) {
            if (self::isPortalUsernameTaken($bean->stic_portal_username, $bean->module_name, $bean->id)) {
                throw new RuntimeException('Portal username already in use by another record.');
            }
        }

        if (empty($bean->stic_portal_hashed)) return;
        $submitted = $bean->stic_portal_hashed;
        $fetched   = $bean->fetched_row['stic_portal_hashed'] ?? null;
        if ($submitted !== $fetched) {
            $plain = $submitted;
            $alreadyHashed = (strlen($plain) >= 60 && preg_match('/^\$2[ayb]\$\d{2}\$/', $plain));
            if ($alreadyHashed) {
                $GLOBALS['log']->debug($logPrefix . "SKIP — already a bcrypt hash (len=" . strlen($plain) . "), not re-hashing");
                $bean->stic_portal_password_changed = self::nowDb();
                $bean->stic_portal_force_pw_change = 0;
                self::setPasswordExpiration($bean);
                $bean->stic_portal_reset_token = '';
                $bean->stic_portal_reset_expires = '';
                // Real change (e.g., an admin pasted a hash) vs. the login
                // re-hash and follow-up saves, which resubmit the value just
                // persisted (fetched_row is not refreshed by save()): only
                // the former ends the user's open sessions.
                if (self::storedHashDiffers($bean, $submitted)) {
                    self::invalidatePortalSessions($bean);
                }
                return;
            }
            $GLOBALS['log']->debug($logPrefix . "plaintext (len=" . strlen($plain) . ") — validating and hashing");
            $violations = self::validatePasswordPolicy($plain);
            if (!empty($violations)) throw new RuntimeException('Password policy violations: ' . implode("\n", $violations));
            $oldHash = $fetched;
            if (self::isPasswordInHistory($bean, $plain)) throw new RuntimeException('Password was used recently. Please choose a different password.');
            self::archivePasswordHistory($bean, $oldHash);
            $bean->stic_portal_hashed = self::hashPassword($plain);
            $bean->stic_portal_password_changed = self::nowDb();
            $bean->stic_portal_force_pw_change = 0;
            self::setPasswordExpiration($bean);
            $bean->stic_portal_reset_token = '';
            $bean->stic_portal_reset_expires = '';
            // Real password change: end the user's open sessions and
            // remember-me so they must log in again with the new password.
            self::invalidatePortalSessions($bean);
        }
    }

    /**
 * Force re-authentication of a portal user: clears the stored portal
     * session id (single-session enforcement rejects every active session on
     * its next request) and the remember-me token (cached credentials stop
     * working), so the user has to log in again. Called on every real
     * password change (processBeforeSave) — the fields are persisted by the
     * save that triggered the change, so no save is done here.
     *
 * @param SugarBean|null $bean Contact or Account whose sessions to end.
     * @return void
     */
    public static function invalidatePortalSessions($bean = null)
    {
        if (!$bean || empty($bean->id)) return;
        $GLOBALS['log']->info(__METHOD__ . " - Password changed: ending open sessions and remember-me for {$bean->module_name}:{$bean->id}");
        $bean->stic_portal_session_id = '';
        $bean->stic_portal_remember_token = '';
        if (!headers_sent()) {
            self::setRememberCookie('', time() - 3600);
        }
        // Also revoke this user's OAuth access/refresh tokens, otherwise
        // an attacker with an already-issued Bearer keeps API access for up to
        // 30 days after the victim resets the password.
        global $db;
        $portalType = ($bean->module_name === 'Accounts') ? 'Account' : 'Contact';
        $desc = $db->quoted($portalType . '|' . $bean->id);
        $rev = $db->query("UPDATE oauth2tokens SET token_is_revoked = 1 WHERE description = $desc AND token_is_revoked = 0");
        $GLOBALS['log']->info(__METHOD__ . ' - OAuth tokens revoked: ' . $db->getAffectedRowCount($rev));
    }

    /**
 * Whether a submitted (already hashed) password differs from the hash
     * currently persisted in the DB. fetched_row is not refreshed by save(),
     * so follow-up saves of the same bean in one request (remember-me token,
     * portal session id) resubmit the just-persisted hash: comparing against
     * the stored value distinguishes a real change from those re-saves.
     *
 * @param SugarBean $bean Contact or Account.
     * @param string $submittedHash Submitted bcrypt hash.
     * @return bool True when the submitted hash is a new one.
     */
    private static function storedHashDiffers($bean, $submittedHash)
    {
        global $db;
        $stored = $db->getOne("SELECT stic_portal_hashed FROM {$bean->table_name} WHERE id=" . $db->quoted($bean->id));
        return $stored !== $submittedHash;
    }

    /**
 * Human-readable summary of the active password policy, localized with
     * the given Administration language strings (used by the reset-confirm and
     * change-password pages so both always show the same text).
     *
 * @param array $modStrings Administration module language strings.
     * @return string
     */
    public static function getPasswordPolicyHelpText($modStrings)
    {
        // The SAME labels as the validation errors (LBL_PORTAL_MSG_POLICY_*):
        // a requirement reads identically before and after failing it.
        $reqs = array();
        if (SticPortalConfigUtils::get('PORTAL_PASSWORD_REQUIRE_UPPER', '0') === '1') $reqs[] = $modStrings['LBL_PORTAL_MSG_POLICY_UPPER'] ?? 'At least one uppercase letter is required.';
        if (SticPortalConfigUtils::get('PORTAL_PASSWORD_REQUIRE_LOWER', '0') === '1') $reqs[] = $modStrings['LBL_PORTAL_MSG_POLICY_LOWER'] ?? 'At least one lowercase letter is required.';
        if (SticPortalConfigUtils::get('PORTAL_PASSWORD_REQUIRE_NUMBER', '0') === '1') $reqs[] = $modStrings['LBL_PORTAL_MSG_POLICY_NUMBER'] ?? 'At least one number is required.';
        if (SticPortalConfigUtils::get('PORTAL_PASSWORD_REQUIRE_SPECIAL', '0') === '1') $reqs[] = $modStrings['LBL_PORTAL_MSG_POLICY_SPECIAL'] ?? 'At least one special character is required.';
        $min = sprintf($modStrings['LBL_PORTAL_MSG_POLICY_MINLEN'] ?? 'Minimum length is %s characters.', SticPortalConfigUtils::get('PORTAL_PASSWORD_MIN_LENGTH', '8'));
        return implode("\n", array_merge(array($min), $reqs));
    }

    // ── Security notifications ───────────────────────
    public static function sendSecurityNotification($bean, $eventType)
    {
        $settingMap = array('password_changed' => 'PORTAL_NOTIFY_PASSWORD_CHANGED', 'new_login' => 'PORTAL_NOTIFY_NEW_LOGIN', 'account_locked' => 'PORTAL_NOTIFY_ACCOUNT_LOCKED', 'reset_requested' => 'PORTAL_NOTIFY_RESET_REQUESTED');
        $templateMap = array('password_changed' => 'PORTAL_TMPL_NOTIFY_PWCHG', 'new_login' => 'PORTAL_TMPL_NOTIFY_LOGIN', 'account_locked' => 'PORTAL_TMPL_NOTIFY_LOCK', 'reset_requested' => 'PORTAL_TMPL_NOTIFY_RESET');
        $labelKeyMap = array('password_changed' => 'LBL_STIC_PORTAL_NOTIFY_PWCHG', 'new_login' => 'LBL_STIC_PORTAL_NOTIFY_LOGIN', 'account_locked' => 'LBL_STIC_PORTAL_NOTIFY_LOCK', 'reset_requested' => 'LBL_STIC_PORTAL_NOTIFY_RESET');
        if (!isset($settingMap[$eventType]) || SticPortalConfigUtils::get($settingMap[$eventType], '0') !== '1') return false;
        $to = self::getPrimaryEmail($bean);
        if (empty($to)) return false;
        $title = SticPortalConfigUtils::get('PORTAL_TITLE', 'SinergiaCRM Portal');
        $ip = htmlspecialchars($_SERVER['REMOTE_ADDR'] ?? 'unknown', ENT_QUOTES, 'UTF-8');
        $ua = htmlspecialchars($_SERVER['HTTP_USER_AGENT'] ?? 'unknown', ENT_QUOTES, 'UTF-8');
        $now = date('Y-m-d H:i:s');

        $templateId = SticPortalConfigUtils::get($templateMap[$eventType], '');
        // Default subject/body from Administration language strings
        $adminStrings = return_module_language($GLOBALS['current_language'], 'Administration');
        $labelKey = $labelKeyMap[$eventType] . '_SUBJECT';
        $labelKeyBody = $labelKeyMap[$eventType] . '_BODY';
        $subject = $adminStrings[$labelKey];
        $bodyHtml = $adminStrings[$labelKeyBody];

        if (!empty($templateId)) {
            $tmpl = BeanFactory::getBean('EmailTemplates', $templateId);
            if ($tmpl && $tmpl->id) {
                if (!empty($tmpl->subject)) $subject = html_entity_decode($tmpl->subject, ENT_QUOTES);
                $tmplBody = self::getTemplateBodyHtml($tmpl);
                if ($tmplBody !== '') $bodyHtml = $tmplBody;
            }
        }

        // Portal variables are parsed manually; record variables go through the
        // SinergiaCRM template parser (see parsePortalTemplate()).
        $portalVars = self::getStandardPortalVars($bean) + array(
            '$notification_time'   => $now,
            '$notification_ip'     => $ip,
            '$notification_ua'     => $ua,
            '$notification_event'  => $eventType,
        );
        $subject  = self::parsePortalTemplate($subject, $bean, $portalVars);
        $bodyHtml = self::parsePortalTemplate($bodyHtml, $bean, $portalVars);
        $bodyText = strip_tags(str_replace(array('<br>', '</p>'), array("\n", "\n\n"), $bodyHtml));

        // Canonical portal sender (ActionsUtils::sendMail): outbound account
        // resolution, SMTP diagnostics and token-redacted failure log.
        require_once 'SticInclude/Portal/ActionsUtils.php';
        $sent = SticPortalActionsUtils::sendMail(
            $subject, $bodyHtml, array($to), array(), array(),
            array('to_name' => self::getRecipientName($bean), 'from_name' => $title)
        );
        if ($sent) {
            // Archive in the record's History so every portal email is related
            // to its Contact/Account (tokens are redacted by the archiver).
            SticPortalActionsUtils::archiveSentEmail($bean, $subject, $bodyHtml, array($to));
        }
        return $sent;
    }

    // ── Login audit ──────────────────────────────────
    public static function recordLoginAudit($bean, $type, $username, $ipAddress, $userAgent, $success, $failureReason = null, $authMethod = 'pwd_login', $oauthClientId = '', $oauthClientName = '')
    {
        global $db;
        $id = create_guid();
        $now = self::nowDb();
        // Canonical module names for parent_type (some callers pass the
        // singular bean type), so the audit ListView filter and the flex
        // relate links work with the standard parent_type_display list.
        $typeMap = array('Contact' => 'Contacts', 'Account' => 'Accounts');
        if (isset($typeMap[$type])) $type = $typeMap[$type];
        // Clamp free-text input to the column widths (usernames come from POST)
        $username = substr((string)$username, 0, 100);
        $failureReason = substr((string)$failureReason, 0, 32);
        $authMethod = substr((string)$authMethod, 0, 40);
        $oauthClientId = substr((string)$oauthClientId, 0, 36);
        $oauthClientName = substr((string)$oauthClientName, 0, 255);
        $query = "INSERT INTO stic_portal_login_audit (id, parent_id, parent_type, username, ip_address, user_agent, success, failure_reason, auth_method, oauth_client_id, oauth_client_name, date_entered, date_modified, deleted) VALUES ("
            . $db->quoted($id) . ", "
            . ($bean ? $db->quoted($bean->id) : 'NULL') . ", "
            . ($type ? $db->quoted($type) : 'NULL') . ", "
            . $db->quoted($username) . ", "
            . $db->quoted($ipAddress) . ", "
            . $db->quoted(substr($userAgent, 0, 500)) . ", "
            . ($success ? '1' : '0') . ", "
            . ($failureReason ? $db->quoted($failureReason) : 'NULL') . ", "
            . $db->quoted($authMethod) . ", "
            . ($oauthClientId !== '' ? $db->quoted($oauthClientId) : 'NULL') . ", "
            . ($oauthClientName !== '' ? $db->quoted($oauthClientName) : 'NULL') . ", "
            . $db->quoted($now) . ", "
            . $db->quoted($now) . ", 0)";
        $db->query($query);
    }

    // ── Helpers ─────────────────────────────────────

    /**
 * Load all fields from the given _cstm table onto the bean.
     * Also syncs them into $bean->fetched_row so processBeforeSave
     * sees consistent values (avoids false "password changed" detection).
     *
 * @param SugarBean $bean
     * @param string $cstmTable e.g. 'contacts_cstm'
     */
    public static function loadCustomFields($bean, $cstmTable)
    {
        global $db;
        $result = $db->limitQuery("SELECT * FROM $cstmTable WHERE id_c=" . $db->quoted($bean->id), 0, 1);
        $row = $db->fetchByAssoc($result);
        if ($row) {
            foreach ($row as $k => $v) {
                if ($k !== 'id_c') {
                    $bean->$k = $v;
                    $bean->fetched_row[$k] = $v;
                }
            }
        }
    }

    public static function getPrimaryEmail($bean)
    {
        if (!empty($bean->email1)) return $bean->email1;
        if (isset($bean->emailAddress) && method_exists($bean->emailAddress, 'getPrimaryAddress')) {
            $addr = $bean->emailAddress->getPrimaryAddress($bean);
            if ($addr) return $addr;
        }
        global $db;
        $r = $db->limitQuery("SELECT ea.email_address FROM email_addr_bean_rel eabr JOIN email_addresses ea ON ea.id=eabr.email_address_id WHERE eabr.bean_id=" . $db->quoted($bean->id) . " AND eabr.primary_address=1 AND eabr.deleted=0 AND ea.deleted=0", 0, 1);
        $row = $db->fetchByAssoc($r);
        return $row ? $row['email_address'] : '';
    }

    public static function getRecipientName($bean)
    {
        if (!empty($bean->first_name) || !empty($bean->last_name)) return trim(($bean->first_name ?? '') . ' ' . ($bean->last_name ?? ''));
        return $bean->name ?? '';
    }

    // ── Rate limit for magic link ────────────────────
    public static function isMagicLinkRateLimited($identifier, $identifierType = 'username')
    {
        global $db;
        $maxPerMin = 1;
        $maxPerHr = 5;
        // Clamp to the column widths (usernames come from POST)
        $identifier = substr((string)$identifier, 0, 100);
        $identifierType = substr((string)$identifierType, 0, 10);
        $ident = $db->quoted($identifier);
        $idType = $db->quoted($identifierType);
        $result = $db->query("SELECT COUNT(*) c FROM stic_portal_magic_links WHERE identifier=$ident AND identifier_type=$idType AND window_start > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 60 SECOND) AND deleted=0");
        $row = $db->fetchByAssoc($result);
        if ($result === false || $row === false) return true; // fail-closed
        if ($row && (int)$row['c'] >= $maxPerMin) return true;
        if ($identifierType === 'ip') {
            $result = $db->query("SELECT COUNT(*) c FROM stic_portal_magic_links WHERE identifier=$ident AND identifier_type='ip' AND window_start > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 HOUR) AND deleted=0");
            $row = $db->fetchByAssoc($result);
            if ($row && (int)$row['c'] >= $maxPerHr) return true;
        }
        $id = create_guid();
        $now = self::nowDb();
        $db->query("INSERT INTO stic_portal_magic_links (id, identifier, identifier_type, window_start) VALUES (" . $db->quoted($id) . ", $ident, $idType, " . $db->quoted($now) . ")");
        return false;
    }

    // ── Password change ──────────────────────────────
    public static function changePassword($bean, $currentPassword, $newPassword, $confirmPassword, $ipAddress = '')
    {
        if ($newPassword !== $confirmPassword) return array('success' => false, 'error' => translate('LBL_PORTAL_MSG_PASSWORDS_MISMATCH', 'Administration'));
        // Lockout applies here too: guessing the current password must not be
        // an unlimited offline-style oracle.
        $lockout = self::checkLockout($bean);
        if ($lockout['locked']) {
            $mins = max(1, ceil($lockout['remaining_seconds'] / 60));
            return array('success' => false, 'error' => sprintf(translate('LBL_PORTAL_MSG_ACCOUNT_LOCKED_RETRY', 'Administration'), $mins));
        }
        if (!self::verifyPassword($currentPassword, $bean->stic_portal_hashed)) {
            $lockedNow = self::recordFailedAttempt($bean, $ipAddress);
            $key = $lockedNow ? 'LBL_PORTAL_MSG_ACCOUNT_LOCKED_RETRY' : 'LBL_PORTAL_MSG_CURRENT_PASSWORD_WRONG';
            if ($lockedNow) {
                $mins = max(1, ceil((int)SticPortalConfigUtils::get('PORTAL_LOCKOUT_DURATION_MINUTES', 30)));
                return array('success' => false, 'error' => sprintf(translate($key, 'Administration'), $mins));
            }
            return array('success' => false, 'error' => translate($key, 'Administration'));
        }
        $GLOBALS['log']->debug(__METHOD__ . " - current password verified for {$bean->id}, setting hashed_c with plaintext");
        // Set hashed_c directly with plaintext — processBeforeSave validates policy, checks history, and hashes
        $bean->stic_portal_hashed = $newPassword;
        $bean->stic_portal_force_pw_change = 0;
        try {
            $bean->save();
        } catch (RuntimeException $e) {
            $GLOBALS['log']->error(__METHOD__ . ' - save rejected: ' . $e->getMessage());
            return array('success' => false, 'error' => translate('LBL_PORTAL_MSG_SAVE_ERROR', 'Administration'));
        }
        $GLOBALS['log']->debug(__METHOD__ . " - save done for {$bean->id}");
        self::sendSecurityNotification($bean, 'password_changed');
        return array('success' => true);
    }
}
