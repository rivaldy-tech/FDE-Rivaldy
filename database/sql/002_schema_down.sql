-- =============================================================================
-- Book Management Platform (BMP) — PostgreSQL 17 Schema Rollback (DOWN)
-- Urutan penghapusan mengikuti ketergantungan Foreign Key secara terbalik.
-- =============================================================================

BEGIN;

DROP INDEX IF EXISTS idx_publishers_name_trgm;
DROP INDEX IF EXISTS idx_authors_name_trgm;
DROP INDEX IF EXISTS idx_books_title_trgm;

DROP TABLE IF EXISTS book_audits;
DROP TABLE IF EXISTS book_authors;
DROP TABLE IF EXISTS books;
DROP TABLE IF EXISTS authors;
DROP TABLE IF EXISTS publishers;

DROP TABLE IF EXISTS activity_log;
DROP TABLE IF EXISTS role_has_permissions;
DROP TABLE IF EXISTS model_has_roles;
DROP TABLE IF EXISTS model_has_permissions;
DROP TABLE IF EXISTS roles;
DROP TABLE IF EXISTS permissions;

DROP TABLE IF EXISTS personal_access_tokens;
DROP TABLE IF EXISTS sessions;
DROP TABLE IF EXISTS password_reset_tokens;
DROP TABLE IF EXISTS users;

COMMIT;
