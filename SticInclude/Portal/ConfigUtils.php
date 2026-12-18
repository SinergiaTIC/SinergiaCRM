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

/**
 * SticPortalConfigUtils
 *
 * Read / write helpers for the portal configuration settings.
 * Settings are stored in the SuiteCRM `config` table under the
 * category `portal`, using the core Administration bean for CRUD.
 *
 * Nothing is pre-seeded in the `config` table: a setting that has no row behaves
 * exactly like its system default (see DEFAULTS), so the migrations only create
 * the shipped email templates — the references to them live here. The admin page
 * shows the same defaults, and the first time the portal configuration is saved
 * the chosen values are persisted as regular `config` rows.
 */
class SticPortalConfigUtils
{
    const CATEGORY = 'portal';

    /**
 * System defaults for the settings that must resolve to a non-empty value.
     * Used when the key has no row in the `config` table.
     * The template UUIDs are the ones created by the shipped language scripts
     * (SticUpdates/Languages/<lang>/..._EmailTemplates.sql) and are stable across
     * installations; the notification toggles ship enabled.
     */
    const DEFAULTS = array(
        'PORTAL_TITLE'                   => 'SinergiaCRM Portal',
        'PORTAL_TMPL_CRED_CONTACTS'      => 'befd67fa-6017-11f1-8186-2299bea897ad',
        'PORTAL_TMPL_CRED_ACCOUNTS'      => 'befe7460-6017-11f1-8186-2299bea897ad',
        'PORTAL_TMPL_RESET'              => 'beff7975-6017-11f1-8186-2299bea897ad',
        'PORTAL_TMPL_MAGIC'              => 'bf00573f-6017-11f1-8186-2299bea897ad',
        'PORTAL_TMPL_NOTIFY_PWCHG'       => 'bf0102a9-6017-11f1-8186-2299bea897ad',
        'PORTAL_TMPL_NOTIFY_LOGIN'       => 'bf01ff0f-6017-11f1-8186-2299bea897ad',
        'PORTAL_TMPL_NOTIFY_LOCK'        => 'bf02dda3-6017-11f1-8186-2299bea897ad',
        'PORTAL_TMPL_NOTIFY_RESET'       => 'bf03d86f-6017-11f1-8186-2299bea897ad',
        'PORTAL_NOTIFY_PASSWORD_CHANGED' => '1',
        'PORTAL_NOTIFY_NEW_LOGIN'        => '1',
        'PORTAL_NOTIFY_ACCOUNT_LOCKED'   => '1',
        'PORTAL_NOTIFY_RESET_REQUESTED'  => '1',
        'PORTAL_USERNAME_FIELD_CONTACTS'   => 'email',
        'PORTAL_USERNAME_FIELD_ACCOUNTS'    => 'email',
        'PORTAL_SESSIONS_INVALIDATED_AT'    => '0',
        // Password policy (admin-configurable; previously missing from DEFAULTS so
        // they were never persisted by saveFromPost even though the form posts them)
        'PORTAL_PASSWORD_MIN_LENGTH'        => '8',
        'PORTAL_PASSWORD_HISTORY_COUNT'     => '0',
        'PORTAL_PASSWORD_REQUIRE_UPPER'     => '0',
        'PORTAL_PASSWORD_REQUIRE_LOWER'     => '0',
        'PORTAL_PASSWORD_REQUIRE_NUMBER'    => '0',
        'PORTAL_PASSWORD_REQUIRE_SPECIAL'   => '0',
        'PORTAL_PASSWORD_EXPIRATION_DAYS'   => '0',
        'PORTAL_LOGO_WIDTH'                 => '212',
        'PORTAL_MAX_FAILED_ATTEMPTS'        => '5',
        'PORTAL_LOCKOUT_DURATION_MINUTES'   => '30',
        'PORTAL_REMEMBER_ME_DAYS'           => '30',
        'PORTAL_SESSION_TIMEOUT_MINUTES'    => '60',
        'PORTAL_AUDIT_RETENTION_DAYS'       => '365',
        'PORTAL_ALLOW_CONCURRENT_SESSIONS'  => '0',
        'PORTAL_INVITATION_LIMIT'           => '100',
        'PORTAL_MAGIC_LINK_ENABLED'         => '0',
        'PORTAL_MAGIC_LINK_EXP_MIN'         => '15',
    );

    /**
 * Get the Administration bean with settings loaded for the portal category.
     * @return Administration The bean with portal settings cached in memory.
     */
    private static function getAdmin()
    {
        if (empty($GLOBALS['sticPortalConfigAdmin'])) {
            $admin = BeanFactory::newBean('Administration');
            $admin->retrieveSettings(self::CATEGORY, true);
            $GLOBALS['sticPortalConfigAdmin'] = $admin;
        }
        return $GLOBALS['sticPortalConfigAdmin'];
    }

    /**
 * Clear the cached Administration bean so the next call reloads from DB.
     */
    private static function clearAdminCache()
    {
        unset($GLOBALS['sticPortalConfigAdmin']);
    }

    /**
 * Get a single portal configuration value.
     * Resolution order: stored `config` row → system default (DEFAULTS) → $default.
     * @param string $name The setting key (e.g., 'PORTAL_TITLE').
     * @param mixed $default Value to return if the key is neither stored nor has a system default.
     * @return mixed The stored value, the system default, or the given default.
     */
    public static function get($name, $default = null)
    {
        $admin = self::getAdmin();
        $key = self::CATEGORY . '_' . $name;
        if (isset($admin->settings[$key])) {
            return $admin->settings[$key];
        }
        return array_key_exists($name, self::DEFAULTS) ? self::DEFAULTS[$name] : $default;
    }

    /**
 * Set a single portal configuration value.
     * Uses the core Administration::saveSetting() which writes to the `config` table.
     * @param string $name The setting key (e.g., 'PORTAL_TITLE').
     * @param mixed $value The value to store. Will be cast to string.
     */
    public static function set($name, $value)
    {
        $admin = self::getAdmin();
        $admin->saveSetting(self::CATEGORY, $name, (string) $value);
        // Refresh the cached value so subsequent get() returns the new value
        $admin->settings[self::CATEGORY . '_' . $name] = (string) $value;
    }


    /**
 * Get all portal configuration settings as an associative array.
     * Settings with no stored row are included with their system default, so the
     * admin page renders exactly what the code would use.
     * @return array Associative array of name => value for all portal settings.
     */
    public static function getAll()
    {
        $admin = self::getAdmin();
        $prefix = self::CATEGORY . '_';
        $plen = strlen($prefix);
        $out = array();
        foreach ($admin->settings as $k => $v) {
            if (strpos($k, $prefix) === 0) {
                $out[substr($k, $plen)] = $v;
            }
        }
        foreach (self::DEFAULTS as $name => $value) {
            if (!array_key_exists($name, $out)) {
                $out[$name] = $value;
            }
        }
        return $out;
    }

    /**
 * Base URL for every portal link and redirect (login, magic link, reset...).
     * Always the instance site_url: the former PORTAL_HOME_URL setting was
     * removed from Portal Configuration (the portal home IS the site URL).
     * @return string site_url without a trailing slash.
     */
    /**
 * HTML lang code for the standalone portal pages (e.g. 'es-ES', 'en-US').
     * Generic derivation from the SuiteCRM language code ('es_ES' → 'es-ES'):
     * valid BCP 47 without maintaining a per-language map. Falls back to
     * 'en' (same default as the CRM's get_language_header()).
     * @return string
     */
    public static function getHtmlLang()
    {
        $lang = (string)($GLOBALS['current_language'] ?? 'en');
        if ($lang === '') {
            $lang = 'en';
        }
        return str_replace('_', '-', $lang);
    }

    /**
 * URL of the shared portal stylesheet (themes/SuiteP/css/Stic/SticPortal.css)
     * with the canonical CRM cache-busting version (getVersionedPath hashes
     * js_custom_version, the same pattern as the custom JS files).
     * @return string
     */
    public static function getPortalCssLink()
    {
        return getVersionedPath('themes/SuiteP/css/Stic/SticPortal.css');
    }

    public static function getPortalUrl()
    {
        return rtrim((string)($GLOBALS['sugar_config']['site_url'] ?? ''), '/');
    }

    /**
 * Save portal configuration settings from a POST array.
     * Only keys starting with 'PORTAL_' will be saved. Uses the core
     * Administration bean's saveSetting() to persist each key.
     *
 * @param array $post The $_POST array from a form submission.
     * @return array The list of keys that were saved.
     */
    public static function saveFromPost($post)
    {
        $admin = self::getAdmin();
        $saved = array();
        foreach ($post as $k => $v) {
            if (strpos($k, 'PORTAL_') === 0 && array_key_exists($k, self::DEFAULTS)) {
                $val = is_array($v) ? implode(',', $v) : (string) $v;
                // Type validation for known keys
                if (in_array($k, array('PORTAL_MAX_FAILED_ATTEMPTS', 'PORTAL_LOCKOUT_DURATION_MINUTES', 'PORTAL_REMEMBER_ME_DAYS', 'PORTAL_SESSION_TIMEOUT_MINUTES', 'PORTAL_AUDIT_RETENTION_DAYS', 'PORTAL_INVITATION_LIMIT', 'PORTAL_MAGIC_LINK_EXP_MIN', 'PORTAL_PASSWORD_MIN_LENGTH', 'PORTAL_PASSWORD_HISTORY_COUNT', 'PORTAL_PASSWORD_EXPIRATION_DAYS', 'PORTAL_LOGO_WIDTH'), true)) {
                    $val = (string) max(0, min(9999, (int) $val));
                }
                if (in_array($k, array('PORTAL_MAGIC_LINK_ENABLED', 'PORTAL_NOTIFY_PASSWORD_CHANGED', 'PORTAL_NOTIFY_NEW_LOGIN', 'PORTAL_NOTIFY_ACCOUNT_LOCKED', 'PORTAL_NOTIFY_RESET_REQUESTED', 'PORTAL_PASSWORD_REQUIRE_UPPER', 'PORTAL_PASSWORD_REQUIRE_LOWER', 'PORTAL_PASSWORD_REQUIRE_NUMBER', 'PORTAL_PASSWORD_REQUIRE_SPECIAL', 'PORTAL_ALLOW_CONCURRENT_SESSIONS'), true)) {
                    $val = ($val === '1') ? '1' : '0';
                }
                if (in_array($k, array('PORTAL_USERNAME_FIELD_CONTACTS', 'PORTAL_USERNAME_FIELD_ACCOUNTS'), true)) {
                    // Validate against allowed field names
                    $allowed = array('email');
                    $bean = BeanFactory::newBean(($k === 'PORTAL_USERNAME_FIELD_CONTACTS') ? 'Contacts' : 'Accounts');
                    if ($bean) {
                        foreach ($bean->field_defs as $fn => $fd) {
                            if (in_array($fd['type'] ?? '', array('varchar', 'text'), true) && strpos($fn, 'stic_portal_') !== 0) {
                                $allowed[] = $fn;
                            }
                        }
                    }
                    if (!in_array($val, $allowed, true)) continue;
                }
                $admin->saveSetting(self::CATEGORY, $k, $val);
                $admin->settings[self::CATEGORY . '_' . $k] = $val;
                $saved[] = $k;
            }
        }
        $GLOBALS['log']->info(__METHOD__ . " - Saved " . count($saved) . " portal settings");
        return $saved;
    }

    /**
 * Get the URL of the portal logo image.
     * If a custom logo is set in the PORTAL_LOGO setting, return its URL;
     * otherwise return the default company logo URL.
     * @return string The URL of the logo image.
     */
    public static function getLogoUrl()
    {
        $logoFile = self::get('PORTAL_LOGO', '');
        if (!empty($logoFile)) {
            $path = 'custom/themes/default/images/' . $logoFile;
            if (file_exists($path)) {
                return SugarThemeRegistry::current()->getImageURL($logoFile, false, false, false, $path);
            }
        }
        return SugarThemeRegistry::current()->getImageURL('company_logo.png');
    }

    /**
 * Handle a logo file upload from a form submission.
     * Validates the file type (PNG, JPG) and moves it to the
     * custom/themes/default/images directory. Updates the PORTAL_LOGO setting.
     *
 * @param array $fileField The $_FILES array for the uploaded file.
     * @return string|false The new filename if successful, or false on failure.
     */
    public static function handleLogoUpload($fileField)
    {
        if (empty($fileField) || empty($fileField['tmp_name']) || $fileField['error'] !== UPLOAD_ERR_OK) {
            $GLOBALS['log']->error(__METHOD__ . " - Invalid file upload");
            return false;
        }
        // Raster formats only: SVG served same-origin is an XSS vector
        // (scripts can be embedded in SVG files). Use verify_uploaded_image()
        // (same validation as the Configurator company logo upload) to ensure
        // the file is a genuine image, not just a renamed script.
        if (!verify_uploaded_image($fileField['tmp_name'])) {
            $GLOBALS['log']->error(__METHOD__ . " - Invalid image file: " . $fileField['name']);
            return false;
        }
        $allowed = array('image/png' => 'png', 'image/jpeg' => 'jpg');
        $finfo   = function_exists('mime_content_type') ? mime_content_type($fileField['tmp_name']) : $fileField['type'];
        if (!isset($allowed[$finfo])) {
            $GLOBALS['log']->error(__METHOD__ . " - Unsupported file type: $finfo");
            return false;
        }
        // Size and dimension limits
        if ($fileField['size'] > 2 * 1024 * 1024) {
            $GLOBALS['log']->error(__METHOD__ . " - File too large: " . $fileField['size'] . " bytes");
            return false;
        }
        $dims = @getimagesize($fileField['tmp_name']);
        if ($dims === false || $dims[0] > 2000 || $dims[1] > 2000) {
            $GLOBALS['log']->error(__METHOD__ . " - Invalid dimensions");
            return false;
        }
        $ext        = $allowed[$finfo];
        $targetName = 'portal_logo.' . $ext;
        $targetDir  = 'custom/themes/default/images';
        if (!is_dir($targetDir)) @mkdir($targetDir, 0777, true);
        $targetPath = $targetDir . '/' . $targetName;
        if (!move_uploaded_file($fileField['tmp_name'], $targetPath)) {
            $GLOBALS['log']->error(__METHOD__ . " - Failed to move uploaded file to $targetPath");
            return false;
        }
        @chmod($targetPath, 0644);
        self::set('PORTAL_LOGO', $targetName);
        $GLOBALS['log']->info(__METHOD__ . " - Logo uploaded: $targetName");
        return $targetName;
    }

    /**
 * Clear all portal lockouts and failed login attempts for contacts and accounts.
     * Resets stic_portal_failed_attempts and stic_portal_locked_until fields,
     * and deletes all records from stic_portal_login_attempts.
     * Uses SQL directly for performance — may affect many records.
     */
    public static function clearAllLockouts()
    {
        global $db;
        // Portal fields live in the CORE tables (contacts/accounts), so no
        // _cstm alias is needed (the old cc./ac. references broke the query).
        // Batched: full-table writes are split so big instances do not hold
        // long write locks on a single statement.
        foreach (array('contacts', 'accounts') as $table) {
            // MySQL/MariaDB DELETE/UPDATE only accept the single-argument
            // LIMIT n form, so the batches are built with it directly.
            do {
                $res = $db->query("UPDATE $table SET stic_portal_failed_attempts = 0, stic_portal_locked_until = NULL WHERE deleted = 0 AND (stic_portal_failed_attempts IS NOT NULL AND stic_portal_failed_attempts <> 0 OR stic_portal_locked_until IS NOT NULL) LIMIT 5000");
            } while ($db->getAffectedRowCount($res) > 0);
        }
        do {
            $res = $db->query("DELETE FROM stic_portal_login_attempts LIMIT 5000");
        } while ($db->getAffectedRowCount($res) > 0);
        $GLOBALS['log']->info(__METHOD__ . " - All lockouts cleared");
    }

    /**
 * Clear the lockout for a single IP address.
     *
 * @param string $ip The IP address to unlock.
     * @return bool True on success.
     */
    public static function clearIpLockout($ip)
    {
        global $db;
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            return false;
        }
        $qip = $db->quoted($ip);
        $db->query("DELETE FROM stic_portal_login_attempts WHERE ip_address = $qip");
        $GLOBALS['log']->info(__METHOD__ . " - IP lockout cleared for $ip");
        return true;
    }

    /**
 * Get the list of currently locked IP addresses.
     *
 * @return array Array of assoc arrays: ip_address, failed_attempts, locked_until, last_attempt.
     */
    public static function getLockedIps()
    {
        global $db;
        $out = array();
        $result = $db->query("SELECT ip_address, failed_attempts, locked_until, last_attempt FROM stic_portal_login_attempts WHERE deleted = 0 AND locked_until IS NOT NULL AND locked_until > NOW() ORDER BY locked_until DESC LIMIT 200");
        while ($row = $db->fetchByAssoc($result)) {
            $out[] = $row;
        }
        return $out;
    }

    /**
 * Clear all portal sessions for contacts and accounts.
     * Resets stic_portal_session_id to NULL for all records.
     * Uses SQL directly for performance — may affect many records.
     */
    public static function clearAllSessions()
    {
        global $db;
        // Portal fields live in the CORE tables (no _cstm aliases). Batched
        // like clearAllLockouts so big instances do not hold long write locks.
        foreach (array('contacts', 'accounts') as $table) {
            do {
                $res = $db->query("UPDATE $table SET stic_portal_session_id = NULL, stic_portal_remember_token = NULL WHERE deleted = 0 AND (stic_portal_session_id IS NOT NULL OR stic_portal_remember_token IS NOT NULL) LIMIT 5000");
            } while ($db->getAffectedRowCount($res) > 0);
        }
        do {
            $res = $db->query("UPDATE oauth2tokens SET token_is_revoked = 1 WHERE (description LIKE 'Contact|%' OR description LIKE 'Account|%') AND token_is_revoked = 0 LIMIT 5000");
        } while ($db->getAffectedRowCount($res) > 0);
        self::set('PORTAL_SESSIONS_INVALIDATED_AT', (string) time());
        $GLOBALS['log']->info(__METHOD__ . " - All sessions cleared");
    }

    /**
    * Purge old portal login audit records based on the configured retention period.
     * Deletes records from stic_portal_login_audit older than the configured number of days.
     * Throttled to at most one run per hour (it is called from the login path
     * and the audit list view — it must never become a per-request cost) and
     * batched with LIMIT so a huge backlog degrades gracefully instead of
     * holding write locks on a full-table delete. The date
     * columns are covered by standalone indexes (see the module vardefs).
     * @return int The number of records deleted.
     */
    public static function purgeOldAudit()
    {
        // Throttle: at most one purge per hour. The completion stamp is only
        // written AFTER a successful run, so a failed purge retries on the
        // next request instead of waiting out the window.
        $last = (int)(string) self::get('PORTAL_PURGE_LAST_RUN', '0');
        $now = time();
        if ($last > $now - 3600) return 0;

        global $db;
        // Drain budget: batches per invocation. With 5000-row batches this
        // clears up to 100k rows per run, so a large backlog drains in hours
        // instead of the 5k/hour of a single batch.
        $maxBatches = 20;
        $days = (int) self::get('PORTAL_AUDIT_RETENTION_DAYS', 365);
        // MySQL/MariaDB DELETE only accepts the single-argument LIMIT n form.
        if ($days > 0) {
            for ($i = 0; $i < $maxBatches; $i++) {
                $res = $db->query("DELETE FROM stic_portal_login_audit WHERE date_entered < DATE_SUB(UTC_TIMESTAMP(), INTERVAL $days DAY) LIMIT 5000");
                if ($db->getAffectedRowCount($res) < 5000) break;
            }
        }
        // Short-lived infra tables: drop anything older than a day so they
        // cannot grow without bound. Drained like the audit purge.
        for ($i = 0; $i < $maxBatches; $i++) {
            $res = $db->query("DELETE FROM stic_portal_login_attempts WHERE last_attempt < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY) OR last_attempt IS NULL LIMIT 5000");
            if ($db->getAffectedRowCount($res) < 5000) break;
        }
        for ($i = 0; $i < $maxBatches; $i++) {
            $res = $db->query("DELETE FROM stic_portal_magic_links WHERE window_start < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY) LIMIT 5000");
            if ($db->getAffectedRowCount($res) < 5000) break;
        }
        // Portal OAuth tokens ONLY (description 'Contact|id' / 'Account|id'):
        // expired or revoked rows are dead weight; other CRM clients are out
        // of this feature's scope. 90-day grace for forensics/revocation checks.
        for ($i = 0; $i < $maxBatches; $i++) {
            $res = $db->query("DELETE FROM oauth2tokens WHERE (description LIKE 'Contact|%' OR description LIKE 'Account|%') AND (token_is_revoked = 1 OR (access_token_expires IS NOT NULL AND access_token_expires < UTC_TIMESTAMP())) AND date_entered < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 90 DAY) LIMIT 5000");
            if ($db->getAffectedRowCount($res) < 5000) break;
        }
        self::set('PORTAL_PURGE_LAST_RUN', (string) $now);
        $GLOBALS['log']->info(__METHOD__ . " - Purged portal audit/track tables (throttled, drained up to $maxBatches batches)");
    }
}
