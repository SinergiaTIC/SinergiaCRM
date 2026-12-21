-- Portal Authentication: remove the oauth2tokens indexes that the portal
-- feature declared in vardefs. access_token and refresh_token are
-- varchar(4000), so InnoDB only builds truncated prefix indexes for them and
-- SticRefresh ended up dropping and re-adding those indexes on every rebuild.
-- The SticVardefs.php file is removed entirely, so oauth2tokens keeps only
-- its PRIMARY key.
ALTER TABLE oauth2tokens DROP INDEX IF EXISTS idx_oauth2tokens_access_token;
ALTER TABLE oauth2tokens DROP INDEX IF EXISTS idx_oauth2tokens_refresh_token;
ALTER TABLE oauth2tokens DROP INDEX IF EXISTS idx_oauth2tokens_date_entered;
