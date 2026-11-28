<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('problems', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('active_key', 120)->nullable()->unique();
            $table->json('observation');
            $table->char('fingerprint', 64);
            $table->timestampTz('since', 6);
            $table->unsignedInteger('version');
            $table->string('status', 16);
            $table->timestampTz('closed_at', 6)->nullable();
            $table->string('closed_reason', 500)->nullable();
            $table->string('queued_key', 120)->nullable()->index();
            $table->char('queued_fingerprint', 64)->nullable();
            $table->string('queued_trigger', 16)->nullable();
            $table->string('attempt_id', 120)->nullable();
            $table->char('attempted_fingerprint', 64)->nullable();
            $table->ulid('repair_instruction_id')->nullable()->unique();
            $table->string('repair_release', 64)->nullable();
            $table->string('repair_trigger', 16)->nullable();
            $table->timestampTz('repair_started_at', 6)->nullable();
            $table->string('repair_failure', 500)->nullable();
            $table->string('recipient_type', 16)->nullable();
            $table->ulid('recipient_id')->nullable();
            $table->ulid('inbox_id')->nullable();
            $table->ulid('message_id')->nullable();
            $table->string('handoff_request_id', 120)->nullable();
            $table->unsignedInteger('handoff_version')->nullable();
            $table->timestampsTz();

            $table->index(['since', 'id']);
            $table->index(['closed_at', 'id']);
            $table->index(['recipient_type', 'recipient_id', 'message_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('problems');
    }
};
