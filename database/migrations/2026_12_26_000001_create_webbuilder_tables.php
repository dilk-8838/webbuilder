<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sites', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 120);
            $table->string('slug', 80)->unique();
            $table->string('category', 32)->default('saas');
            $table->string('status', 20)->default('draft');
            $table->json('draft_document');
            $table->json('published_document')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('site_revisions', function (Blueprint $table) {
            $table->id();
            $table->uuid('site_id');
            $table->json('document');
            $table->boolean('is_published')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('site_id')->references('id')->on('sites')->cascadeOnDelete();
        });

        Schema::create('form_submissions', function (Blueprint $table) {
            $table->id();
            $table->uuid('site_id');
            $table->string('name', 100);
            $table->string('email', 160);
            $table->text('message');
            $table->timestamps();

            $table->foreign('site_id')->references('id')->on('sites')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_submissions');
        Schema::dropIfExists('site_revisions');
        Schema::dropIfExists('sites');
    }
};
