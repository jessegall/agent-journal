<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An automation that is still being filled in, with only what is known of it, and the hidden automation it is tried with.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('automation_drafts', static function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('actor_id', 64);
            $table->string('place')->index();

            $table->jsonb('fields');

            $table->string('agent_actor_id', 64)->nullable();
            $table->string('set_from')->nullable();

            $table->foreignUlid('automation_id')->nullable()->constrained('automations')->nullOnDelete();
            $table->string('request_key', 100)->nullable();
            $table->unsignedInteger('version');
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('automation_drafts');
    }
};
