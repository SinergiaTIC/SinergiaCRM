
-- ── Removed setting: PORTAL_HOME_URL ────────────────────────────────
-- The portal home URL is now always the instance site_url
-- ($sugar_config['site_url']); the setting no longer exists in Portal
-- Configuration. Delete any stored row so it is not resurrected.
DELETE FROM config WHERE category = 'portal' AND name = 'PORTAL_HOME_URL';

-- ── Remember-me token width fix ──────────────────────────────────────
-- generateRememberToken() stores '<sha256-hex>:<expiry-ts>' (75 chars), but the
-- original column was varchar(64): MySQL silently truncated it and the
-- remember-me validation (LIKE 'hash:%') never matched. Widen the columns.
ALTER TABLE contacts MODIFY stic_portal_remember_token VARCHAR(100) DEFAULT NULL;
ALTER TABLE accounts MODIFY stic_portal_remember_token VARCHAR(100) DEFAULT NULL;
