<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $isPgsql = DB::getDriverName() === 'pgsql';

        Schema::create('books', function (Blueprint $table): void {
            $table->id();
            $table->text('title');
            $table->text('isbn')->nullable();
            $table->text('isbn_normalized')->nullable();
            $table->foreignId('publisher_id')->constrained('publishers')->cascadeOnUpdate()->restrictOnDelete();
            $table->text('status')->default('draft');
            $table->decimal('price', 12, 2)->nullable();
            $table->integer('pages')->nullable();
            $table->date('publication_date')->nullable();
            $table->text('description')->nullable();
            $table->text('cover_path')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();
        });

        if ($isPgsql) {
            DB::statement('CREATE UNIQUE INDEX uq_books_active_isbn_normalized ON books (isbn_normalized) WHERE isbn_normalized IS NOT NULL AND deleted_at IS NULL');
            DB::statement('CREATE INDEX idx_books_active_status_updated ON books (status, updated_at DESC, id DESC) WHERE deleted_at IS NULL');
            DB::statement('CREATE INDEX idx_books_active_publisher ON books (publisher_id, status) WHERE deleted_at IS NULL');
            DB::statement('CREATE INDEX idx_books_active_price ON books (price) WHERE deleted_at IS NULL AND price IS NOT NULL');
            DB::statement('CREATE INDEX idx_books_trashed_deleted_at ON books (deleted_at DESC) WHERE deleted_at IS NOT NULL');

            DB::statement('ALTER TABLE books ADD CONSTRAINT chk_books_title_len CHECK (char_length(btrim(title)) BETWEEN 1 AND 255)');
            DB::statement("ALTER TABLE books ADD CONSTRAINT chk_books_status CHECK (status IN ('draft', 'published'))");
            DB::statement("ALTER TABLE books ADD CONSTRAINT chk_books_isbn_normalized CHECK (isbn_normalized IS NULL OR isbn_normalized ~ '^[0-9]{13}$')");
            DB::statement("ALTER TABLE books ADD CONSTRAINT chk_books_published_requires_isbn CHECK (status <> 'published' OR (isbn IS NOT NULL AND isbn_normalized IS NOT NULL))");
            DB::statement('ALTER TABLE books ADD CONSTRAINT chk_books_price_non_negative CHECK (price IS NULL OR price >= 0)');
            DB::statement('ALTER TABLE books ADD CONSTRAINT chk_books_pages_range CHECK (pages IS NULL OR (pages >= 1 AND pages <= 10000))');
            DB::statement('ALTER TABLE books ADD CONSTRAINT chk_books_description_len CHECK (description IS NULL OR char_length(description) <= 5000)');
        } else {
            Schema::table('books', function (Blueprint $table): void {
                $table->index(['status', 'updated_at'], 'idx_books_status_updated');
                $table->index('publisher_id', 'idx_books_publisher');
                $table->index('isbn_normalized', 'idx_books_isbn_normalized');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
