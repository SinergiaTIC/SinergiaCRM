-- SinergiaCRM: Batch email address validation feature - settings and scheduler record (en)
-- Only executes when the CRM default language matches this folder's language.

REPLACE INTO `stic_settings` (`id`, `date_entered`, `date_modified`, `modified_user_id`, `created_by`, `deleted`, `assigned_user_id`, `type`, `name`, `value`, `description`) VALUES
('5e4977a9-3ca0-494d-a15f-de18edd128c1', NOW(), NOW(), '1', '1', 0, '1', 'EMAIL_VALIDATION', 'email_val_enabled', '1', 'Enables (1) or disables (0) the scheduled batch email address validation job. Enabled by default.'),
('a76f1977-096d-4203-9a76-d6cf3ac29512', NOW(), NOW(), '1', '1', 0, '1', 'EMAIL_VALIDATION', 'email_val_batch_size', '100', 'Maximum number of email addresses validated per scheduled job run. Default: 100.'),
('7cd40c68-1f35-46d7-9bc1-f11b0a719482', NOW(), NOW(), '1', '1', 0, '1', 'EMAIL_VALIDATION', 'email_val_expiration_days', '180', 'Number of days a validation result stays valid. After this period (default: 180 = 6 months), the address is re-queued for validation.'),
('1153fb1c-7d70-4c1c-abd6-adbdfe8dec7b', NOW(), NOW(), '1', '1', 0, '1', 'EMAIL_VALIDATION', 'email_val_strategy', 'internal_smtp', 'Email validation strategy. Default: internal_smtp (SinergiaCRM built-in engine: syntax + DNS MX + SMTP check without sending messages). It can also be the name of a registered external validator.');

-- Scheduled job record: batch email address validation, every 10 minutes.
-- Delete first to avoid duplicated-ID errors when re-running the update script.
DELETE FROM `schedulers` WHERE `id` = 'afe84661-97ee-49b6-a6a8-781db7f1986c';

INSERT INTO `schedulers` (`id`, `deleted`, `date_entered`, `date_modified`, `created_by`, `modified_user_id`, `name`, `job`, `date_time_start`, `date_time_end`, `job_interval`, `time_from`, `time_to`, `last_run`, `status`, `catch_up`) VALUES
('afe84661-97ee-49b6-a6a8-781db7f1986c', 0, NOW(), NOW(), '1', '1', 'SinergiaCRM - Email addresses validation', 'function::validateEmailAddressesBatch', NOW(), NULL, '*/10::*::*::*::*', NULL, NULL, NULL, 'Active', 0);
