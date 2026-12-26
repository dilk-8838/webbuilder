<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_jobs', function (Blueprint $table) {
            $table->id();
            $table->uuid('site_id')->nullable();
            $table->string('kind', 32);
            $table->string('provider', 32)->default('local');
            $table->string('model', 120)->nullable();
            $table->text('prompt')->nullable();
            $table->string('status', 20)->default('completed');
            $table->unsignedInteger('duration_ms')->default(0);
            $table->unsignedInteger('tokens_used')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->foreign('site_id')->references('id')->on('sites')->cascadeOnDelete();
            $table->index(['site_id', 'created_at']);
        });

        Schema::create('site_assets', function (Blueprint $table) {
            $table->id();
            $table->uuid('site_id');
            $table->string('disk', 32)->default('public');
            $table->string('path', 255);
            $table->string('url', 500);
            $table->string('original_name', 160);
            $table->string('mime_type', 80);
            $table->unsignedInteger('size_bytes')->default(0);
            $table->timestamps();

            $table->foreign('site_id')->references('id')->on('sites')->cascadeOnDelete();
            $table->index('site_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_assets');
        Schema::dropIfExists('ai_jobs');
    }
};
