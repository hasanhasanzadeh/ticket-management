<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description');
            $table->string('attachment');
            $table->string('attachment_original_name');
            $table->string('attachment_mime', 127);
            $table->unsignedInteger('attachment_size');
            $table->string('status', 32);
            $table->text('rejection_reason')->nullable();
            $table->timestamp('external_sent_at')->nullable();
            $table->unsignedInteger('external_attempts')->default(0);
            $table->timestamp('next_retry_at')->nullable();
            $table->string('external_reference')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'created_at']);
            $table->index('next_retry_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
