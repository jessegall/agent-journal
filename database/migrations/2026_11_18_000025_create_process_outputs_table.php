<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A run that outlasted its agent's wait goes on as a numbered output: one number per run, never reused.
        DB::statement('create sequence process_output_numbers');

        Schema::create('process_outputs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->unsignedBigInteger('number')->unique();
            $table->foreignUlid('project_id')->constrained('projects')->restrictOnDelete();
            $table->foreignUlid('process_run_id')->unique()->constrained('process_runs')->cascadeOnDelete();
            $table->string('actor_type', 16)->nullable();
            $table->string('actor_id')->nullable();
            $table->unsignedInteger('waited_seconds');
            $table->timestampTz('moved_at');

            $table->index(['project_id', 'actor_type', 'actor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('process_outputs');
        DB::statement('drop sequence if exists process_output_numbers');
    }
};
