<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds when a worker took a run and how many of its files were checked so far. A run made before was held once, for
     * fifteen minutes from its start.
     */
    public function up(): void
    {
        Schema::table('plugin_check_runs', function (Blueprint $table): void {
            $table->timestampTz('started_at')->nullable();
            $table->unsignedInteger('files_checked')->default(0);
            $table->unsignedInteger('files_total')->default(0);
        });

        DB::table('plugin_check_runs')->whereNotNull('claimed_until')->update([
            'started_at' => DB::raw("claimed_until - interval '15 minutes'"),
        ]);
    }
};
