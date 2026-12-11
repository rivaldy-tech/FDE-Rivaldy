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

        Schema::create('authors', function (Blueprint $table) use ($isPgsql): void {
            $table->id();
            $table->text('name');
            $table->text('email');

            if ($isPgsql) {
                $table->text('email_normalized')->storedAs('lower(btrim(email))');
            } else {
                $table->string('email_normalized')->nullable();
            }

            $table->text('role')->default('author');
            $table->text('bio')->nullable();
            $table->date('birth_date')->nullable();
            $table->text('phone')->nullable();
            $table->text('website')->nullable();
            $table->text('address')->nullable();
            $table->text('nationality')->nullable();
            $table->text('photo_path')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();
        });

        if ($isPgsql) {
            DB::statement('CREATE UNIQUE INDEX uq_authors_active_email ON authors (email_normalized) WHERE deleted_at IS NULL');
            DB::statement('CREATE INDEX idx_authors_active_role_name ON authors (role, name, id) WHERE deleted_at IS NULL');
            DB::statement('ALTER TABLE authors ADD CONSTRAINT chk_authors_name_len CHECK (char_length(btrim(name)) BETWEEN 2 AND 120)');
            DB::statement("ALTER TABLE authors ADD CONSTRAINT chk_authors_email_not_blank CHECK (btrim(email) <> '')");
            DB::statement("ALTER TABLE authors ADD CONSTRAINT chk_authors_role CHECK (role IN ('author', 'co-author'))");
            DB::statement('ALTER TABLE authors ADD CONSTRAINT chk_authors_bio_len CHECK (bio IS NULL OR char_length(bio) <= 2000)');
            DB::statement('ALTER TABLE authors ADD CONSTRAINT chk_authors_birth_date CHECK (birth_date IS NULL OR birth_date <= CURRENT_DATE)');
            DB::statement('ALTER TABLE authors ADD CONSTRAINT chk_authors_phone_len CHECK (phone IS NULL OR char_length(phone) <= 30)');
            DB::statement('ALTER TABLE authors ADD CONSTRAINT chk_authors_website_len CHECK (website IS NULL OR char_length(website) <= 2048)');
            DB::statement('ALTER TABLE authors ADD CONSTRAINT chk_authors_address_len CHECK (address IS NULL OR char_length(address) <= 500)');
            DB::statement('ALTER TABLE authors ADD CONSTRAINT chk_authors_nationality_len CHECK (nationality IS NULL OR char_length(btrim(nationality)) BETWEEN 2 AND 100)');
        } else {
            Schema::table('authors', function (Blueprint $table): void {
                $table->index(['role', 'name'], 'idx_authors_role_name');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('authors');
    }
};
