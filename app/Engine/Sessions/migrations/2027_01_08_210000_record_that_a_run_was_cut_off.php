<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps how often in a row the turns of an agent were cut off, and whether its agent still has to go on.
     */
    public function up(): void
    {
        Schema::table('driver_runs', function (Blueprint $table): void {
            $table->unsignedSmallInteger('times_cut_off')->default(0);
            $table->boolean('is_to_go_on')->default(false);
        });

        DB::statement('create index driver_runs_to_go_on_index on driver_runs (id) where is_to_go_on');
    }

    /**
     * Takes the columns and the index away.
     */
    public function down(): void
    {
        Schema::table('driver_runs', function (Blueprint $table): void {
            $table->dropColumn(['times_cut_off', 'is_to_go_on']);
        });
    }
};
