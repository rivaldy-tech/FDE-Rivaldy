-- =============================================================================
-- Book Management Platform (BMP) — Seed Awal RBAC & Data Contoh (Idempoten)
-- Catatan: Gunakan RbacSeeder Laravel untuk permission Filament Shield lengkap.
-- Skrip ini menyiapkan 4 role utama + data awal katalog untuk pengujian DB.
-- =============================================================================

BEGIN;

-- 1. 4 Role Baku (FEAT-002)
INSERT INTO roles (name, guard_name, is_predefined, created_at, updated_at)
VALUES
    ('super_admin', 'web', TRUE, NOW(), NOW()),
    ('admin', 'web', TRUE, NOW(), NOW()),
    ('editor', 'web', TRUE, NOW(), NOW()),
    ('viewer', 'web', TRUE, NOW(), NOW())
ON CONFLICT (name, guard_name) DO UPDATE
    SET is_predefined = EXCLUDED.is_predefined,
        updated_at = NOW();

-- 2. Contoh Publisher Awal
INSERT INTO publishers (name, email, website, phone, address, created_at, updated_at)
VALUES
    ('Gramedia Pustaka Utama', 'editorial@gramedia.example', 'https://gramedia.example', '+622153650110', 'Jakarta, Indonesia', NOW(), NOW()),
    ('Bentang Pustaka', 'hello@bentang.example', 'https://bentang.example', '+622747370635', 'Yogyakarta, Indonesia', NOW(), NOW())
ON CONFLICT DO NOTHING;

-- 3. Contoh Author (primary 'author' & 'co-author')
INSERT INTO authors (name, email, role, bio, nationality, created_at, updated_at)
VALUES
    ('Andrea Hirata', 'andrea.hirata@author.example', 'author', 'Penulis tetralogi Laskar Pelangi.', 'ID', NOW(), NOW()),
    ('Dee Lestari', 'dee.lestari@author.example', 'author', 'Penulis seri Supernova.', 'ID', NOW(), NOW()),
    ('Jim Kay', 'jim.kay@coauthor.example', 'co-author', 'Ilustrator dan co-author edisi bergambar.', 'GB', NOW(), NOW())
ON CONFLICT DO NOTHING;

COMMIT;
