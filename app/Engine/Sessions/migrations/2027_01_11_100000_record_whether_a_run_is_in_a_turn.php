<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps whether a turn runs on the run itself. Of the runs that are open now, a headless one is in its turn, and a
     * terminal is when its newest prompt or stop is a prompt or a refused stop, and nobody stopped it.
     */
    public function up(): void
    {
        Schema::table('driver_runs', function (Blueprint $table): void {
            $table->boolean('is_in_turn')->default(false);
        });

        DB::statement("update driver_runs set is_in_turn = true where not is_ended and type <> 'terminal'");

        DB::statement(<<<'SQL'
            update driver_runs set is_in_turn = true
            where not is_ended and type = 'terminal' and not is_stop_requested and coalesce((
                select calls.event = 'UserPromptSubmit' or calls.refusal is not null from driver_run_hook_calls calls
                where calls.driver_run_id = driver_runs.id and calls.event in ('UserPromptSubmit', 'Stop')
                order by calls.number desc limit 1
            ), false)
            SQL);

        DB::statement('create index driver_runs_in_turn_index on driver_runs (subject) where is_in_turn');
    }

    /**
     * Takes the column and its index away.
     */
    public function down(): void
    {
        Schema::table('driver_runs', function (Blueprint $table): void {
            $table->dropColumn('is_in_turn');
        });
    }
};
