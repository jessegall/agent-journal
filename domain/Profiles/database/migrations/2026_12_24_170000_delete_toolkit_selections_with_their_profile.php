<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Makes a toolkit selection go with its profile, and deletes the selections of the profiles already gone.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('delete from toolkit_selections where not exists (select 1 from profiles where profiles.id = toolkit_selections.profile_id)');

        Schema::table('toolkit_selections', static function (Blueprint $table): void {
            $table->dropColumn('retired_at');
            $table->ulid('profile_id')->change();
            $table->foreign('profile_id')->references('id')->on('profiles')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('toolkit_selections', static function (Blueprint $table): void {
            $table->dropForeign(['profile_id']);
            $table->string('profile_id', 64)->change();
            $table->timestampTz('retired_at')->nullable();
        });
    }
};
