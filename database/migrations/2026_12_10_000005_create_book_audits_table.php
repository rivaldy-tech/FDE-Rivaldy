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

        Schema::create('book_audits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('book_id')->constrained('books')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->text('event');
            $table->jsonb('changes')->default('{}');
            $table->timestampsTz();

            $table->index(['book_id', 'created_at'], 'idx_book_audits_book_created');
            $table->index('user_id', 'idx_book_audits_user_id');
        });

        if ($isPgsql) {
            DB::statement("ALTER TABLE book_audits ADD CONSTRAINT chk_book_audits_event CHECK (event IN ('created', 'updated', 'overwritten', 'published', 'deleted', 'restored'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('book_audits');
    }
};
