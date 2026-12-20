<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What each profile chose of the toolkits, and every Save it made.
 */
return new class extends Migration
{
    /**
     * Creates the selection and choice tables; a journal whose older release made them keeps its own.
     */
    public function up(): void
    {
        if (Schema::hasTable('toolkit_selections')) {
            return;
        }

        Schema::create('toolkit_selections', static function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('profile_id', 64)->unique();

            $table->unsignedInteger('version')->default(0);
            $table->unsignedInteger('applied_version')->default(0);

            $table->jsonb('applied_keys')->default('[]');
            $table->jsonb('draft')->nullable();

            $table->string('draft_actor_id', 64)->nullable();
            $table->timestampTz('draft_at')->nullable();
            $table->string('last_provider', 32)->nullable();
            $table->timestampTz('retired_at')->nullable();

            $table->timestampsTz();
        });

        Schema::create('toolkit_choices', static function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->foreignUlid('toolkit_selection_id')->constrained('toolkit_selections')->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->string('profile_name', 120);
            $table->jsonb('manifest');

            $table->string('digest', 64);
            $table->string('actor_id', 64);

            $table->unsignedInteger('restored_from')->nullable();

            $table->timestampsTz();
            $table->unique(['toolkit_selection_id', 'number']);
        });

        DB::statement('create index toolkit_selections_applied_keys on toolkit_selections using gin (applied_keys)');
        DB::statement('create index toolkit_choices_history on toolkit_choices (toolkit_selection_id, created_at desc, id desc)');
    }
};
