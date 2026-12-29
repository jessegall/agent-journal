<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The design system chosen for the journal or a project: the version a person said yes to, and whether to its rules.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artifact_system_choices', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('scope', 110)->unique();
            $table->foreignUlid('artifact_id')->constrained('artifacts')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->char('chosen_by', 26);
            $table->unsignedInteger('rules_version')->nullable();
            $table->char('rules_by', 26)->nullable();
            $table->timestampTz('rules_at')->nullable();
            $table->timestampsTz();

            $table->index(['artifact_id', 'version']);
        });
    }
};
