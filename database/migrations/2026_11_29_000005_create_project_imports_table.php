<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_imports', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('actor_type', 32);
            $table->string('actor_id', 64);
            $table->string('request_key', 128);
            $table->foreignUlid('host_id')->constrained('hosts')->restrictOnDelete();
            $table->string('repository', 2048);
            $table->string('label', 200);
            $table->string('volume', 200)->unique();
            $table->unsignedInteger('attempt');
            $table->string('status', 16);
            $table->string('failure', 500)->nullable();
            // Set together when the import is published.
            $table->foreignUlid('project_id')->nullable()->constrained('projects')->restrictOnDelete();
            $table->foreignUlid('environment_id')->nullable()->constrained('project_environments')->restrictOnDelete();
            $table->timestampsTz();
            $table->unique(['actor_type', 'actor_id', 'request_key']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_imports');
    }
};
