-- =============================================================================
-- Book Management Platform (BMP) — Verifikasi Skema, Constraint & Query Plan
-- Jalankan setelah Docker PostgreSQL menyala:
--   psql -U postgres -d filament_starter -f apps/web/database/sql/004_verify_queries.sql
-- =============================================================================

-- 1. Verifikasi seluruh tabel & jumlah constraint/index
SELECT
    t.tablename,
    (SELECT count(*) FROM pg_indexes i WHERE i.tablename = t.tablename AND i.schemaname = 'public') AS index_count
FROM pg_tables t
WHERE t.schemaname = 'public'
ORDER BY t.tablename;

-- 2. Verifikasi ekstensi pg_trgm aktif
SELECT extname, extversion FROM pg_extension WHERE extname = 'pg_trgm';

-- 3. EXPLAIN (ANALYZE, BUFFERS) — Pencarian Buku Lintas Judul, ISBN, Publisher, Author (FEAT-007)
EXPLAIN (ANALYZE, BUFFERS)
SELECT b.id, b.title, b.isbn, b.status, b.price, b.updated_at
FROM books b
INNER JOIN publishers p ON p.id = b.publisher_id AND p.deleted_at IS NULL
WHERE b.deleted_at IS NULL
  AND (
      b.title ILIKE '%pelangi%'
      OR b.isbn_normalized = '9789793062792'
      OR p.name ILIKE '%pelangi%'
      OR EXISTS (
          SELECT 1
          FROM book_authors ba
          INNER JOIN authors a ON a.id = ba.author_id AND a.deleted_at IS NULL
          WHERE ba.book_id = b.id
            AND a.name ILIKE '%pelangi%'
      )
  )
ORDER BY b.updated_at DESC, b.id DESC
LIMIT 20;

-- 4. EXPLAIN (ANALYZE, BUFFERS) — Dashboard Status Breakdown (FEAT-012)
EXPLAIN (ANALYZE, BUFFERS)
SELECT
    COUNT(*) FILTER (WHERE deleted_at IS NULL) AS active_books,
    COUNT(*) FILTER (WHERE deleted_at IS NULL AND status = 'published') AS published_books,
    COUNT(*) FILTER (WHERE deleted_at IS NULL AND status = 'draft') AS draft_books,
    COUNT(*) FILTER (WHERE deleted_at IS NOT NULL) AS archived_books
FROM books;

-- 5. EXPLAIN (ANALYZE, BUFFERS) — Author Picker Filtered by Role (FEAT-003 / FEAT-008)
EXPLAIN (ANALYZE, BUFFERS)
SELECT id, name, photo_path, role
FROM authors
WHERE deleted_at IS NULL
  AND role = 'author'
  AND name ILIKE '%andrea%'
ORDER BY name ASC, id ASC
LIMIT 20;
