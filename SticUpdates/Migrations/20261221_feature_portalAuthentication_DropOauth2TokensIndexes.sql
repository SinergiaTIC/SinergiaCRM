-- Portal Authentication: remove the oauth2tokens token lookup indexes that the
-- portal feature declared in vardefs. access_token and refresh_token are
-- varchar(4000), so InnoDB only builds truncated prefix indexes for them and
-- SticRefresh ended up dropping and re-adding those indexes on every rebuild.
-- The vardefs no longer declare them (only idx_oauth2tokens_date_entered is
-- kept, to serve the portal token retention purge).
ALTER TABLE oauth2tokens DROP INDEX IF EXISTS idx_oauth2tokens_access_token;
ALTER TABLE oauth2tokens DROP INDEX IF EXISTS idx_oauth2tokens_refresh_token;
