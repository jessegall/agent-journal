<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps the digest of the applied choice on its selection, the name of the build its agents start on.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('toolkit_selections', static function (Blueprint $table): void {
            $table->string('applied_digest', 64)->nullable();
        });

        DB::statement('update toolkit_selections set applied_digest = choices.digest from toolkit_choices choices where choices.toolkit_selection_id = toolkit_selections.id and choices.number = toolkit_selections.applied_version');
    }

    public function down(): void
    {
        Schema::table('toolkit_selections', static function (Blueprint $table): void {
            $table->dropColumn('applied_digest');
        });
    }
};
