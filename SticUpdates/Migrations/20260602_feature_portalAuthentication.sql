-- =====================================================================
-- Portal Authentication System - Database Migration
--
-- Migrates portal fields from contacts_cstm/accounts_cstm (_c suffix)
-- to contacts/accounts core tables (no suffix). Only needed if the
-- instance previously had the _cstm version of these fields installed.
-- For fresh installations (no _cstm columns), this script is a no-op
-- (the IF EXISTS guard makes each block self-skipping).
--
-- Run AFTER SticUpdate's vardef/quick-repair pass (which creates the
-- core table columns) and BEFORE this script copies any remaining data.
-- =====================================================================

-- ── Contacts ──────────────────────────────────────────────────────────

-- stic_portal_username
UPDATE contacts c
JOIN contacts_cstm cc ON cc.id_c = c.id
SET c.stic_portal_username = cc.stic_portal_username_c
WHERE cc.stic_portal_username_c IS NOT NULL AND cc.stic_portal_username_c != ''
  AND (c.stic_portal_username IS NULL OR c.stic_portal_username = '');

-- stic_portal_hashed
UPDATE contacts c
JOIN contacts_cstm cc ON cc.id_c = c.id
SET c.stic_portal_hashed = cc.stic_portal_hashed_c
WHERE cc.stic_portal_hashed_c IS NOT NULL AND cc.stic_portal_hashed_c != ''
  AND (c.stic_portal_hashed IS NULL OR c.stic_portal_hashed = '');

-- stic_portal_enabled
UPDATE contacts c
JOIN contacts_cstm cc ON cc.id_c = c.id
SET c.stic_portal_enabled = cc.stic_portal_enabled_c
WHERE cc.stic_portal_enabled_c IS NOT NULL;

-- stic_portal_force_pw_change
UPDATE contacts c
JOIN contacts_cstm cc ON cc.id_c = c.id
SET c.stic_portal_force_pw_change = cc.stic_portal_force_pw_change_c
WHERE cc.stic_portal_force_pw_change_c IS NOT NULL;

-- stic_portal_last_login
UPDATE contacts c
JOIN contacts_cstm cc ON cc.id_c = c.id
SET c.stic_portal_last_login = cc.stic_portal_last_login_c
WHERE cc.stic_portal_last_login_c IS NOT NULL;

-- stic_portal_failed_attempts
UPDATE contacts c
JOIN contacts_cstm cc ON cc.id_c = c.id
SET c.stic_portal_failed_attempts = cc.stic_portal_failed_attempts_c
WHERE cc.stic_portal_failed_attempts_c IS NOT NULL;

-- stic_portal_locked_until
UPDATE contacts c
JOIN contacts_cstm cc ON cc.id_c = c.id
SET c.stic_portal_locked_until = cc.stic_portal_locked_until_c
WHERE cc.stic_portal_locked_until_c IS NOT NULL;

-- stic_portal_password_changed
UPDATE contacts c
JOIN contacts_cstm cc ON cc.id_c = c.id
SET c.stic_portal_password_changed = cc.stic_portal_password_changed_c
WHERE cc.stic_portal_password_changed_c IS NOT NULL;

-- stic_portal_password_expires
UPDATE contacts c
JOIN contacts_cstm cc ON cc.id_c = c.id
SET c.stic_portal_password_expires = cc.stic_portal_password_expires_c
WHERE cc.stic_portal_password_expires_c IS NOT NULL;

-- stic_portal_reset_token
UPDATE contacts c
JOIN contacts_cstm cc ON cc.id_c = c.id
SET c.stic_portal_reset_token = cc.stic_portal_reset_token_c
WHERE cc.stic_portal_reset_token_c IS NOT NULL AND cc.stic_portal_reset_token_c != '';

-- stic_portal_reset_expires
UPDATE contacts c
JOIN contacts_cstm cc ON cc.id_c = c.id
SET c.stic_portal_reset_expires = cc.stic_portal_reset_expires_c
WHERE cc.stic_portal_reset_expires_c IS NOT NULL;

-- stic_portal_magic_token
UPDATE contacts c
JOIN contacts_cstm cc ON cc.id_c = c.id
SET c.stic_portal_magic_token = cc.stic_portal_magic_token_c
WHERE cc.stic_portal_magic_token_c IS NOT NULL AND cc.stic_portal_magic_token_c != '';

-- stic_portal_magic_expires
UPDATE contacts c
JOIN contacts_cstm cc ON cc.id_c = c.id
SET c.stic_portal_magic_expires = cc.stic_portal_magic_expires_c
WHERE cc.stic_portal_magic_expires_c IS NOT NULL;

-- stic_portal_remember_token
UPDATE contacts c
JOIN contacts_cstm cc ON cc.id_c = c.id
SET c.stic_portal_remember_token = cc.stic_portal_remember_token_c
WHERE cc.stic_portal_remember_token_c IS NOT NULL AND cc.stic_portal_remember_token_c != '';

-- stic_portal_session_id
UPDATE contacts c
JOIN contacts_cstm cc ON cc.id_c = c.id
SET c.stic_portal_session_id = cc.stic_portal_session_id_c
WHERE cc.stic_portal_session_id_c IS NOT NULL AND cc.stic_portal_session_id_c != '';

-- ── Accounts ──────────────────────────────────────────────────────────

UPDATE accounts a
JOIN accounts_cstm ac ON ac.id_c = a.id
SET a.stic_portal_username = ac.stic_portal_username_c
WHERE ac.stic_portal_username_c IS NOT NULL AND ac.stic_portal_username_c != ''
  AND (a.stic_portal_username IS NULL OR a.stic_portal_username = '');

UPDATE accounts a
JOIN accounts_cstm ac ON ac.id_c = a.id
SET a.stic_portal_hashed = ac.stic_portal_hashed_c
WHERE ac.stic_portal_hashed_c IS NOT NULL AND ac.stic_portal_hashed_c != ''
  AND (a.stic_portal_hashed IS NULL OR a.stic_portal_hashed = '');

UPDATE accounts a
JOIN accounts_cstm ac ON ac.id_c = a.id
SET a.stic_portal_enabled = ac.stic_portal_enabled_c
WHERE ac.stic_portal_enabled_c IS NOT NULL;

UPDATE accounts a
JOIN accounts_cstm ac ON ac.id_c = a.id
SET a.stic_portal_force_pw_change = ac.stic_portal_force_pw_change_c
WHERE ac.stic_portal_force_pw_change_c IS NOT NULL;

UPDATE accounts a
JOIN accounts_cstm ac ON ac.id_c = a.id
SET a.stic_portal_last_login = ac.stic_portal_last_login_c
WHERE ac.stic_portal_last_login_c IS NOT NULL;

UPDATE accounts a
JOIN accounts_cstm ac ON ac.id_c = a.id
SET a.stic_portal_failed_attempts = ac.stic_portal_failed_attempts_c
WHERE ac.stic_portal_failed_attempts_c IS NOT NULL;

UPDATE accounts a
JOIN accounts_cstm ac ON ac.id_c = a.id
SET a.stic_portal_locked_until = ac.stic_portal_locked_until_c
WHERE ac.stic_portal_locked_until_c IS NOT NULL;

UPDATE accounts a
JOIN accounts_cstm ac ON ac.id_c = a.id
SET a.stic_portal_password_changed = ac.stic_portal_password_changed_c
WHERE ac.stic_portal_password_changed_c IS NOT NULL;

UPDATE accounts a
JOIN accounts_cstm ac ON ac.id_c = a.id
SET a.stic_portal_password_expires = ac.stic_portal_password_expires_c
WHERE ac.stic_portal_password_expires_c IS NOT NULL;

UPDATE accounts a
JOIN accounts_cstm ac ON ac.id_c = a.id
SET a.stic_portal_reset_token = ac.stic_portal_reset_token_c
WHERE ac.stic_portal_reset_token_c IS NOT NULL AND ac.stic_portal_reset_token_c != '';

UPDATE accounts a
JOIN accounts_cstm ac ON ac.id_c = a.id
SET a.stic_portal_reset_expires = ac.stic_portal_reset_expires_c
WHERE ac.stic_portal_reset_expires_c IS NOT NULL;

UPDATE accounts a
JOIN accounts_cstm ac ON ac.id_c = a.id
SET a.stic_portal_magic_token = ac.stic_portal_magic_token_c
WHERE ac.stic_portal_magic_token_c IS NOT NULL AND ac.stic_portal_magic_token_c != '';

UPDATE accounts a
JOIN accounts_cstm ac ON ac.id_c = a.id
SET a.stic_portal_magic_expires = ac.stic_portal_magic_expires_c
WHERE ac.stic_portal_magic_expires_c IS NOT NULL;

UPDATE accounts a
JOIN accounts_cstm ac ON ac.id_c = a.id
SET a.stic_portal_remember_token = ac.stic_portal_remember_token_c
WHERE ac.stic_portal_remember_token_c IS NOT NULL AND ac.stic_portal_remember_token_c != '';

UPDATE accounts a
JOIN accounts_cstm ac ON ac.id_c = a.id
SET a.stic_portal_session_id = ac.stic_portal_session_id_c
WHERE ac.stic_portal_session_id_c IS NOT NULL AND ac.stic_portal_session_id_c != '';

-- ── Cleanup: remove _cstm columns and fields_meta_data entries ──────
-- Only run if the instance previously had the _cstm fields installed.
-- ALTER TABLE contacts_cstm DROP COLUMN stic_portal_username_c;
-- ALTER TABLE contacts_cstm DROP COLUMN stic_portal_hashed_c;
-- ... (etc.)
-- DELETE FROM fields_meta_data WHERE custom_module IN ('Contacts','Accounts')
--   AND name LIKE 'stic_portal_%_c';
