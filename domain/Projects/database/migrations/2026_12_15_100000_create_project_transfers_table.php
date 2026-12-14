<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the project_transfers table: files moving between a linked machine and the journal, with their preview.
     */
    public function up(): void
    {
        Schema::create('project_transfers', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->foreignUlid('project_id')->constrained('projects')->cascadeOnDelete();

            $table->text('direction');
            $table->text('status');
            $table->text('machine_list');
            $table->text('machine_list_digest');
            $table->text('server_list_digest')->nullable();
            $table->text('base')->nullable();

            $table->boolean('includes_history')->default(false);
            $table->jsonb('preview')->nullable();

            $table->timestampsTz();
        });
    }
};
