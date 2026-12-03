<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained();
            $table->string('slug', 100);
            $table->string('title', 140);
            $table->string('type', 50);
            $table->string('custom_type', 80)->nullable();
            $table->string('format', 20);
            $table->text('description')->nullable();
            $table->string('venue', 180)->nullable();
            $table->dateTime('starts_at')->nullable();
            $table->string('timezone', 64);
            $table->json('form_fields');
            $table->unsignedInteger('version')->default(1);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['company_id', 'slug']);
        });

        Schema::create('event_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained();
            $table->string('reference', 32)->unique();
            $table->string('submission_key', 32);
            $table->string('attendee_name', 100);
            $table->json('answers');
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamps();
            $table->unique(['event_id', 'submission_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_registrations');
        Schema::dropIfExists('events');
    }
};
