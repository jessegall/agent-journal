<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflows', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('type');
            $table->unsignedInteger('version');
            $table->string('subject_key');
            $table->jsonb('input');
            $table->string('status');
            $table->jsonb('result')->nullable();
            $table->jsonb('failure')->nullable();
            $table->unsignedBigInteger('next_sequence')->default(1);
            $table->boolean('poll_dirty')->default(false);
            $table->jsonb('last_observation')->nullable();
            $table->timestampsTz();
            $table->unique(['type', 'subject_key']);
            $table->index(['status', 'id']);
        });

        Schema::create('workflow_history', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('workflow_id')->constrained('workflows')->cascadeOnDelete();
            $table->string('stream');
            $table->unsignedBigInteger('position');
            $table->string('request_type');
            $table->unsignedInteger('request_version');
            $table->jsonb('input');
            $table->string('status');
            $table->string('outcome_tag')->nullable();
            $table->jsonb('result')->nullable();
            $table->string('failure_code')->nullable();
            $table->timestampTz('deadline_at')->nullable();
            $table->unsignedBigInteger('completion_sequence')->nullable();
            $table->string('inverse_type')->nullable();
            $table->unsignedInteger('inverse_version')->nullable();
            $table->jsonb('inverse_input')->nullable();
            $table->string('inverse_status')->nullable();
            $table->foreignUlid('discharge_entry_id')->nullable();
            $table->foreignUlid('dependency_entry_id')->nullable();
            $table->unique(['workflow_id', 'stream', 'position']);
            $table->unique(['workflow_id', 'completion_sequence']);
        });

        Schema::table('workflow_history', function (Blueprint $table): void {
            $table->foreign('discharge_entry_id')->references('id')->on('workflow_history');
            $table->foreign('dependency_entry_id')->references('id')->on('workflow_history');
        });

        Schema::create('routine_updates', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('run_id')->constrained('workflows')->cascadeOnDelete();
            $table->string('message_key');
            $table->string('method');
            $table->unsignedInteger('version');
            $table->jsonb('input');
            $table->timestampTz('accepted_at');
            $table->string('status');
            $table->foreignUlid('suspended_entry_id')->nullable()->constrained('workflow_history');
            $table->unsignedBigInteger('delivery_sequence')->nullable();
            $table->string('outcome_tag')->nullable();
            $table->jsonb('reply')->nullable();
            $table->string('failure_code')->nullable();
            $table->unique(['run_id', 'message_key']);
            $table->unique(['run_id', 'delivery_sequence']);
        });

        Schema::create('routine_attempts', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('entry_id')->constrained('workflow_history')->cascadeOnDelete();
            $table->string('direction');
            $table->unsignedBigInteger('generation');
            $table->string('resource_key');
            $table->string('dispatch_state');
            $table->string('send_state');
            $table->string('reconciliation_outcome')->nullable();
            $table->unique(['entry_id', 'direction', 'generation']);
            $table->index(['dispatch_state', 'id']);
            $table->index(['resource_key', 'send_state']);
        });

        Schema::create('routine_command_receipts', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('entry_id')->constrained('workflow_history')->cascadeOnDelete();
            $table->string('direction');
            $table->string('command_type');
            $table->unsignedInteger('command_version');
            $table->string('outcome_tag');
            $table->jsonb('result')->nullable();
            $table->string('failure_code')->nullable();
            $table->unique(['entry_id', 'direction']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('routine_command_receipts');
        Schema::dropIfExists('routine_attempts');
        Schema::dropIfExists('routine_updates');
        Schema::dropIfExists('workflow_history');
        Schema::dropIfExists('workflows');
    }
};
