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

        Schema::create('publishers', function (Blueprint $table) use ($isPgsql): void {
            $table->id();
            $table->text('name');

            if ($isPgsql) {
                $table->text('name_normalized')->storedAs('lower(btrim(name))');
            } else {
                $table->string('name_normalized')->nullable();
            }

            $table->text('email')->nullable();
            $table->text('website')->nullable();
            $table->text('phone')->nullable();
            $table->text('address')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();
        });

        if ($isPgsql) {
            DB::statement('CREATE UNIQUE INDEX uq_publishers_active_name ON publishers (name_normalized) WHERE deleted_at IS NULL');
            DB::statement('ALTER TABLE publishers ADD CONSTRAINT chk_publishers_name_len CHECK (char_length(btrim(name)) BETWEEN 1 AND 255)');
            DB::statement('ALTER TABLE publishers ADD CONSTRAINT chk_publishers_website_len CHECK (website IS NULL OR char_length(website) <= 2048)');
            DB::statement('ALTER TABLE publishers ADD CONSTRAINT chk_publishers_phone_len CHECK (phone IS NULL OR char_length(phone) <= 50)');
            DB::statement('ALTER TABLE publishers ADD CONSTRAINT chk_publishers_address_len CHECK (address IS NULL OR char_length(address) <= 1000)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('publishers');
    }
};
