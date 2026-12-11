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

        Schema::create('book_authors', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('book_id')->constrained('books')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('authors')->cascadeOnUpdate()->restrictOnDelete();
            $table->text('role');
            $table->smallInteger('position')->default(0);
            $table->timestampsTz();

            $table->unique(['book_id', 'author_id'], 'uq_book_authors_book_author');
            $table->unique(['book_id', 'role', 'position'], 'uq_book_authors_slot_position');
            $table->index(['author_id', 'role', 'book_id'], 'idx_book_authors_author_role');
        });

        if ($isPgsql) {
            DB::statement("CREATE UNIQUE INDEX uq_book_authors_one_primary ON book_authors (book_id) WHERE role = 'author'");
            DB::statement("ALTER TABLE book_authors ADD CONSTRAINT chk_book_authors_role CHECK (role IN ('author', 'co-author'))");
            DB::statement("ALTER TABLE book_authors ADD CONSTRAINT chk_book_authors_position CHECK ((role = 'author' AND position = 0) OR (role = 'co-author' AND position BETWEEN 1 AND 3))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('book_authors');
    }
};
