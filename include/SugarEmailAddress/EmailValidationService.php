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
// Prevents directly accessing this file from a web browser
declare(strict_types=1); // Must be the first statement in the file

if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

/**
 * Possible states of an email address after a validation check.
 */
enum ValidationStatus: string
{
    case UNVERIFIED = 'unverified'; // Never validated (initial state)
    case VALID      = 'valid';      // SMTP server accepted the recipient
    case INVALID    = 'invalid';    // Permanent failure (bad syntax, no DNS, mailbox does not exist)
    case CATCH_ALL  = 'catch_all';  // Server accepts every address (result not conclusive per recipient)
    case UNKNOWN    = 'unknown';    // Temporary failure (greylisting, rate limit, timeout). Does not touch invalid_email
}

/**
 * Immutable value object holding the result of a single email validation.
 */
readonly class ValidationResult
{
    public function __construct(
        public ValidationStatus $status,
        public string $logMessage
    ) {
    }
}

/**
 * Possible origins of the validation state of an email address.
 */
enum ValidationSource: string
{
    case MANUAL          = 'manual';          // Set by a user from the UI
    case BATCH_VALIDATOR = 'batch_validator'; // Set by the scheduled batch validation job
}

/**
 * Orchestrator of the batch email address validation process.
 *
 * Runs as a scheduled job: takes a queue of addresses from the email_addresses
 * table, validates each one through the strategy-resolved validator
 * (see EmailValidatorFactory) and keeps the native invalid_email flag in sync
 * while always protecting decisions made manually by users.
 */
class EmailValidationService
{
    private const int SMTP_TIMEOUT_SECONDS = 5;              // Socket connect/read/write timeout (hardcoded, not exposed in settings)
    private const int RATE_LIMIT_SLEEP_US = 200_000;         // Pause between validations, in microseconds (200 ms)
    private const int LOCK_MAX_AGE_SECONDS = 900;            // Lock file maximum age (15 minutes)
    private const string LOCK_FILE = 'email_validation_batch.lock';

    /**
     * Entry point called by the scheduled job "validateEmailAddressesBatch".
     *
     * @return bool True when the batch finished (or was skipped due to lock), false on fatal error
     */
    public static function runBatch(): bool
    {
        global $db, $sugar_config;

        require_once 'modules/stic_Settings/Utils.php';

        // Respect the global enable/disable setting
        if (stic_SettingsUtils::getSetting('email_val_enabled') !== '1') {
            $GLOBALS['log']->debug('EmailValidationService: batch validation is disabled (email_val_enabled != 1). Skipping run.');
            return true;
        }

        // Concurrency control: skip silently if a recent run is still in progress
        if (self::isLocked()) {
            $GLOBALS['log']->debug('EmailValidationService: another batch is already running (lock file found). Skipping run.');
            return true;
        }

        touch(self::lockFilePath());

        try {
            $batchSize = (int) stic_SettingsUtils::getSetting('email_val_batch_size');
            if ($batchSize <= 0) {
                $batchSize = 100; // Default from the spec
            }

            $expirationDays = (int) stic_SettingsUtils::getSetting('email_val_expiration_days');
            if ($expirationDays <= 0) {
                $expirationDays = 180; // Default from the spec
            }

            $queue = self::selectQueue($db, $expirationDays, $batchSize);
            if (empty($queue)) {
                $GLOBALS['log']->debug('EmailValidationService: validation queue is empty. Nothing to do.');
                return true;
            }

            $validator = EmailValidatorFactory::getValidator();

            foreach ($queue as $row) {
                $result = $validator->validate((string) $row['email_address']);
                self::applyResult($db, $row, $result);

                // Rate limiting between addresses
                usleep(self::RATE_LIMIT_SLEEP_US);
            }

            return true;
        } catch (\Throwable $e) {
            $GLOBALS['log']->error('EmailValidationService: fatal error running the batch: ' . $e->getMessage());
            return false;
        } finally {
            self::releaseLock();
        }
    }

    /**
     * Selects the next batch of addresses to validate, respecting manual decisions.
     *
     * @param \DBManager $db
     * @param int $expirationDays Days of validity of a validation before re-queuing
     * @param int $batchSize Maximum number of addresses to process in this run
     * @return array<int, array<string, mixed>>
     */
    private static function selectQueue(\DBManager $db, int $expirationDays, int $batchSize): array
    {
        $sql = "SELECT id, email_address, invalid_email, validation_source
                FROM email_addresses
                WHERE deleted = 0
                  AND opt_out = 0
                  AND NOT (invalid_email = 1 AND validation_source = 'manual')
                  AND (
                      last_validated_date IS NULL
                      OR last_validated_date < DATE_SUB(UTC_TIMESTAMP(), INTERVAL " . $expirationDays . " DAY)
                  )
                ORDER BY
                    last_validated_date IS NULL DESC,
                    last_validated_date ASC
                LIMIT " . $batchSize;

        $result = $db->query($sql);
        $queue = [];
        while ($row = $db->fetchByAssoc($result)) {
            $queue[] = $row;
        }

        return $queue;
    }

    /**
     * Persists the validation outcome of one address following the business rules:
     *
     * 1. INVALID      -> invalid_email = 1 (source becomes batch_validator)
     * 2. VALID/CATCH  -> invalid_email = 0 only when it was not set manually
     * 3. UNKNOWN      -> invalid_email is left untouched, date is refreshed so the
     *                    address moves to the end of the queue
     *
     * @param \DBManager $db
     * @param array<string, mixed> $row Row fetched from the queue (id, email_address, ...)
     * @param ValidationResult $result
     * @return void
     */
    private static function applyResult(\DBManager $db, array $row, ValidationResult $result): void
    {
        $utcNow = gmdate('Y-m-d H:i:s');
        $id = $db->quote((string) $row['id']);
        $logMessage = $db->quote(mb_substr($result->logMessage, 0, 255));
        $status = $db->quote($result->status->value);
        $source = $db->quote(ValidationSource::BATCH_VALIDATOR->value);

        switch ($result->status) {
            case ValidationStatus::INVALID:
                $sql = "UPDATE email_addresses
                        SET invalid_email = 1,
                            validation_status = '{$status}',
                            validation_source = '{$source}',
                            last_validated_date = '{$utcNow}',
                            validation_log = '{$logMessage}'
                        WHERE id = '{$id}'";
                break;

            case ValidationStatus::VALID:
            case ValidationStatus::CATCH_ALL:
                // Never clear a flag set manually by a user
                $sql = "UPDATE email_addresses
                        SET validation_status = '{$status}',
                            validation_source = '{$source}',
                            last_validated_date = '{$utcNow}',
                            validation_log = '{$logMessage}',
                            invalid_email = CASE WHEN validation_source = 'batch_validator' OR invalid_email = 0 THEN 0 ELSE invalid_email END
                        WHERE id = '{$id}'";
                break;

            case ValidationStatus::UNKNOWN:
            case ValidationStatus::UNVERIFIED:
            default:
                $sql = "UPDATE email_addresses
                        SET validation_status = '{$status}',
                            last_validated_date = '{$utcNow}',
                            validation_log = '{$logMessage}'
                        WHERE id = '{$id}'";
                break;
        }

        if (!$db->query($sql)) {
            $GLOBALS['log']->error('EmailValidationService: failed to persist validation result for email_addresses.id=' . $row['id']);
        }
    }

    /**
     * Returns the sender identity (MAIL FROM / HELO domain) taken from the system
     * outbound mailer settings, with fallback to the notification address.
     *
     * @return array{email: string, heloDomain: string}|null Null when no identity can be resolved
     */
    public static function getSenderIdentity(): ?array
    {
        global $sugar_config;

        $senderEmail = '';

        // 1st choice: system outbound mailer "from" address
        try {
            $oe = new \OutboundEmail();
            $systemMailer = $oe->getSystemMailerSettings();
            if (!empty($systemMailer->smtp_from_addr)) {
                $senderEmail = $systemMailer->smtp_from_addr;
            }
        } catch (\Throwable $e) {
            $GLOBALS['log']->warn('EmailValidationService: could not read system mailer settings: ' . $e->getMessage());
        }

        // 2nd choice: admin "Email Notification Settings" / config fallback
        if ($senderEmail === '' && !empty($sugar_config['notify_fromaddress'])) {
            $senderEmail = (string) $sugar_config['notify_fromaddress'];
        }

        // 3rd choice: "fromaddress" stored in the config table (Email::getSystemDefaultEmail pattern)
        if ($senderEmail === '') {
            try {
                $db = \DBManagerFactory::getInstance();
                $fromAddress = $db->getOne("SELECT value FROM config WHERE name = 'fromaddress'");
                if (!empty($fromAddress)) {
                    $senderEmail = (string) $fromAddress;
                }
            } catch (\Throwable $e) {
                $GLOBALS['log']->warn('EmailValidationService: could not read the fromaddress config: ' . $e->getMessage());
            }
        }

        if ($senderEmail === '') {
            $GLOBALS['log']->error('EmailValidationService: no sender identity available. Configure the system outbound email or notify_fromaddress.');
            return null;
        }

        $parts = explode('@', $senderEmail);
        $heloDomain = count($parts) === 2 ? $parts[1] : '';

        return ['email' => $senderEmail, 'heloDomain' => $heloDomain];
    }

    /**
     * Checks whether the lock file exists and is still fresh (< LOCK_MAX_AGE_SECONDS).
     *
     * @return bool
     */
    private static function isLocked(): bool
    {
        $path = self::lockFilePath();
        if (!file_exists($path)) {
            return false;
        }

        $age = time() - (int) filemtime($path);
        if ($age > self::LOCK_MAX_AGE_SECONDS) {
            // Stale lock from a crashed run: remove it
            @unlink($path);
            return false;
        }

        return true;
    }

    /**
     * Removes the lock file.
     *
     * @return void
     */
    private static function releaseLock(): void
    {
        @unlink(self::lockFilePath());
    }

    /**
     * Full path of the lock file (inside the CRM cache directory).
     *
     * @return string
     */
    private static function lockFilePath(): string
    {
        global $sugar_config;
        $cacheDir = $sugar_config['cache_dir'] ?? 'cache/';

        return rtrim($cacheDir, '/') . '/' . self::LOCK_FILE;
    }
}
