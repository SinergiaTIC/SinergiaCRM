-- SinergiaCRM: Batch email address validation feature
-- Schema changes for the email_addresses table.
-- Settings (stic_settings) and the scheduler record are inserted per language in
-- SticUpdates/Languages/<lang>/20261213_feature_EmailValidationBatch.sql,
-- which only executes when the CRM default language matches.

ALTER TABLE `email_addresses`
  ADD COLUMN `validation_status` varchar(20) NOT NULL DEFAULT 'unverified' COMMENT 'Status of the last email address validation: unverified, valid, invalid, catch_all, unknown',
  ADD COLUMN `last_validated_date` datetime NULL DEFAULT NULL COMMENT 'UTC date and time of the last validation check executed by the validator',
  ADD COLUMN `validation_source` varchar(20) NOT NULL DEFAULT 'manual' COMMENT 'Origin of the current validation state: manual (user) or batch_validator (scheduled job)',
  ADD COLUMN `validation_log` varchar(255) NULL DEFAULT NULL COMMENT 'Technical message of the last validation result (e.g. SMTP server reply)';

ALTER TABLE `email_addresses`
  ADD INDEX `idx_email_validation_queue` (`deleted`, `opt_out`, `last_validated_date`);
