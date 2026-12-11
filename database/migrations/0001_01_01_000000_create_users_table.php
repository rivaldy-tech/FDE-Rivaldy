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

        Schema::create('users', function (Blueprint $table) use ($isPgsql): void {
            $table->id();
            $table->text('name');
            $table->text('email');

            if ($isPgsql) {
                $table->text('email_normalized')->storedAs('lower(btrim(email))');
            } else {
                $table->string('email_normalized')->nullable()->unique();
            }

            $table->timestampTz('email_verified_at')->nullable();
            $table->text('password');
            $table->rememberToken();
            $table->text('avatar')->nullable();
            $table->text('bio')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestampTz('last_login_at')->nullable();
            $table->timestampsTz();

            $table->index(['is_active', 'created_at'], 'idx_users_active_created');
        });

        if ($isPgsql) {
            DB::statement('CREATE UNIQUE INDEX uq_users_email_normalized ON users (email_normalized)');
            DB::statement("ALTER TABLE users ADD CONSTRAINT chk_users_name_not_blank CHECK (btrim(name) <> '')");
            DB::statement("ALTER TABLE users ADD CONSTRAINT chk_users_email_not_blank CHECK (btrim(email) <> '')");
            DB::statement('ALTER TABLE users ADD CONSTRAINT chk_users_bio_length CHECK (bio IS NULL OR char_length(bio) <= 500)');
        }

        Schema::create('password_reset_tokens', function (Blueprint $table): void {
            $table->text('email')->primary();
            $table->text('token');
            $table->timestampTz('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table): void {
            $table->text('id')->primary();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
