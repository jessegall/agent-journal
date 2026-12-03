<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A folder on another computer, linked to the journal from that computer: its project, the machine's name and the
 * folder's path there. The report of a folder names the machine it came from when that is not the journal's.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('host_machine_folders', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('project_id')->unique()->constrained('projects')->cascadeOnDelete();
            $table->string('actor_type');
            $table->string('actor_id');
            $table->string('host_machine_name', 120);
            $table->string('path', 1000);
            $table->timestampTz('removed_at')->nullable();
            $table->timestampsTz();
            $table->index(['actor_type', 'actor_id']);
        });

        Schema::table('project_export_attempts', function (Blueprint $table): void {
            $table->string('host_machine_name', 120)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('project_export_attempts', function (Blueprint $table): void {
            $table->dropColumn('host_machine_name');
        });

        Schema::dropIfExists('host_machine_folders');
    }
};
