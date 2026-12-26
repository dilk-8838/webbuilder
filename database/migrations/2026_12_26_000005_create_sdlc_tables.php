<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('site_id')->nullable();
            $table->string('name', 120);
            $table->text('prompt');
            $table->string('project_type', 40)->default('landing');
            $table->string('complexity', 20)->default('simple'); // simple|moderate|advanced|enterprise
            $table->string('mode', 20)->default('guided'); // autonomous|guided|manual
            $table->string('status', 32)->default('pending');
            $table->string('selected_stack', 40)->default('static-html');
            $table->unsignedTinyInteger('current_phase')->default(1);
            $table->unsignedTinyInteger('progress_pct')->default(0);
            $table->unsignedInteger('tokens_used')->default(0);
            $table->decimal('estimated_cost_usd', 10, 4)->default(0);
            $table->json('prompt_analysis')->nullable();
            $table->json('memory_summary')->nullable();
            $table->timestamp('paused_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('deployed_at')->nullable();
            $table->string('deployed_url', 300)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'updated_at']);
            $table->foreign('site_id')->references('id')->on('sites')->nullOnDelete();
        });

        Schema::create('project_phases', function (Blueprint $table) {
            $table->id();
            $table->uuid('project_id');
            $table->unsignedTinyInteger('phase_number'); // 1..7
            $table->string('name', 100);
            $table->string('status', 32)->default('pending');
            $table->boolean('requires_approval')->default(false);
            $table->timestamp('approved_at')->nullable();
            $table->text('skip_reason')->nullable();
            $table->json('outputs_summary')->nullable();
            $table->timestamps();

            $table->unique(['project_id', 'phase_number']);
            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
        });

        Schema::create('project_tasks', function (Blueprint $table) {
            $table->id();
            $table->uuid('project_id');
            $table->foreignId('phase_id')->constrained('project_phases')->cascadeOnDelete();
            $table->string('task_key', 64);
            $table->string('specialist', 40);
            $table->string('title', 160);
            $table->string('status', 32)->default('pending');
            $table->json('depends_on')->nullable();
            $table->unsignedTinyInteger('attempt_count')->default(0);
            $table->unsignedTinyInteger('max_attempts')->default(2);
            $table->unsignedInteger('tokens_used')->default(0);
            $table->text('last_error')->nullable();
            $table->json('result_summary')->nullable();
            $table->timestamps();

            $table->unique(['project_id', 'task_key']);
            $table->index(['project_id', 'status']);
            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
        });

        Schema::create('project_artifacts', function (Blueprint $table) {
            $table->id();
            $table->uuid('project_id');
            $table->unsignedTinyInteger('phase_number');
            $table->string('kind', 64);
            $table->unsignedInteger('version')->default(1);
            $table->string('format', 16)->default('markdown'); // markdown|json
            $table->longText('content');
            $table->timestamps();

            $table->index(['project_id', 'phase_number', 'kind']);
            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
        });

        Schema::create('project_requirements', function (Blueprint $table) {
            $table->id();
            $table->uuid('project_id');
            $table->string('req_id', 20); // FR-001, NFR-001, SEC-001, UI-001
            $table->string('category', 16); // FR|NFR|SEC|UI
            $table->string('priority', 16)->default('medium'); // critical|high|medium|low
            $table->text('description');
            $table->text('acceptance_criteria')->nullable();
            $table->string('design_ref', 120)->nullable();
            $table->string('file_ref', 200)->nullable();
            $table->string('test_ref', 200)->nullable();
            $table->string('status', 32)->default('pending');
            $table->timestamps();

            $table->unique(['project_id', 'req_id']);
            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
        });

        Schema::create('project_files', function (Blueprint $table) {
            $table->id();
            $table->uuid('project_id');
            $table->string('rel_path', 255);
            $table->string('sha256', 64);
            $table->string('module', 60)->default('core');
            $table->unsignedInteger('size_bytes')->default(0);
            $table->unsignedInteger('version')->default(1);
            $table->string('source', 24)->default('scaffold'); // scaffold|ai|patch|manual
            $table->timestamps();

            $table->unique(['project_id', 'rel_path']);
            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
        });

        Schema::create('project_checkpoints', function (Blueprint $table) {
            $table->id();
            $table->uuid('project_id');
            $table->string('label', 120);
            $table->unsignedTinyInteger('phase_number')->default(1);
            $table->json('snapshot_files'); // { rel_path => { sha256, content } } for rollback & diffs
            $table->json('changed_files')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['project_id', 'created_at']);
            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
        });

        Schema::create('project_defects', function (Blueprint $table) {
            $table->id();
            $table->uuid('project_id');
            $table->string('defect_id', 20); // DEF-001
            $table->string('severity', 16)->default('medium'); // critical|high|medium|low
            $table->string('req_id', 20)->nullable();
            $table->text('description');
            $table->text('root_cause')->nullable();
            $table->text('fix_summary')->nullable();
            $table->string('status', 24)->default('open'); // open|fixed|verified|deferred
            $table->timestamps();

            $table->unique(['project_id', 'defect_id']);
            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
        });

        Schema::create('project_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('project_id');
            $table->unsignedTinyInteger('phase_number')->default(1);
            $table->string('specialist', 40)->default('orchestrator');
            $table->string('level', 16)->default('info'); // info|success|warn|error
            $table->text('message');
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['project_id', 'id']);
            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_events');
        Schema::dropIfExists('project_defects');
        Schema::dropIfExists('project_checkpoints');
        Schema::dropIfExists('project_files');
        Schema::dropIfExists('project_requirements');
        Schema::dropIfExists('project_artifacts');
        Schema::dropIfExists('project_tasks');
        Schema::dropIfExists('project_phases');
        Schema::dropIfExists('projects');
    }
};
