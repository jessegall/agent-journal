<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The group an agent put a program no rule knows into, one per program in each project: a test, a build, a check or
 * an ordinary tool.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shell_command_classifications', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('program');
            $table->string('group');
            $table->string('actor_type');
            $table->string('actor_id');
            $table->timestampsTz();

            $table->unique(['project_id', 'program']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shell_command_classifications');
    }
};
