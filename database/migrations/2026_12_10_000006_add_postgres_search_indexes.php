<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');

        DB::statement('CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_books_title_trgm ON books USING GIN (title gin_trgm_ops) WHERE deleted_at IS NULL');
        DB::statement('CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_authors_name_trgm ON authors USING GIN (name gin_trgm_ops) WHERE deleted_at IS NULL');
        DB::statement('CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_publishers_name_trgm ON publishers USING GIN (name gin_trgm_ops) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP INDEX CONCURRENTLY IF EXISTS idx_publishers_name_trgm');
        DB::statement('DROP INDEX CONCURRENTLY IF EXISTS idx_authors_name_trgm');
        DB::statement('DROP INDEX CONCURRENTLY IF EXISTS idx_books_title_trgm');
    }
};
