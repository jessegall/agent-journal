<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lets a subagent a driver starts itself have a run of its own, inside the run of the driver that brings its calls.
     * It has at most one such run open at a time.
     */
    public function up(): void
    {
        Schema::table('driver_runs', static function (Blueprint $table): void {
            $table->foreignUlid('host_run_id')->nullable()->index()->constrained('driver_runs')->cascadeOnDelete();
            $table->string('native_key', 64)->nullable();
        });

        DB::statement(<<<'SQL'
            create unique index driver_runs_one_open_native_run on driver_runs (native_key)
            where native_key is not null and is_ended = false
            SQL);

        DB::statement(<<<'SQL'
            alter table driver_runs add constraint driver_runs_native_run_has_host
            check ((type = 'observed') = (host_run_id is not null) and (type = 'observed') = (native_key is not null))
            SQL);
    }
};
