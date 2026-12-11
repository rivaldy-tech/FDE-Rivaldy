<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_log', function (Blueprint $table): void {
            $table->id();
            $table->text('log_name')->nullable();
            $table->text('description');
            $table->text('subject_type')->nullable();
            $table->text('event')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->text('causer_type')->nullable();
            $table->unsignedBigInteger('causer_id')->nullable();
            $table->jsonb('properties')->nullable();
            $table->uuid('batch_uuid')->nullable();
            $table->timestampsTz();

            $table->index(['subject_type', 'subject_id'], 'idx_activity_log_subject');
            $table->index(['causer_type', 'causer_id'], 'idx_activity_log_causer');
            $table->index(['log_name', 'created_at'], 'idx_activity_log_name_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_log');
    }
};
