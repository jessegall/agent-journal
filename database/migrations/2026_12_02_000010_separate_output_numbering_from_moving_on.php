<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * An output is numbered when moved_at says and moves on to the background when moved_on_at says: a number given at
 * start has not moved on, and its wait is known only once it does. Every number given before was given on the move.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('process_outputs', function (Blueprint $table) {
            $table->timestampTz('moved_on_at')->nullable();
            $table->unsignedInteger('waited_seconds')->nullable()->change();
        });

        DB::table('process_outputs')->whereNull('moved_on_at')->update(['moved_on_at' => DB::raw('moved_at')]);
    }

    public function down(): void
    {
        DB::table('process_outputs')->whereNull('waited_seconds')->update(['waited_seconds' => 0]);

        Schema::table('process_outputs', function (Blueprint $table) {
            $table->unsignedInteger('waited_seconds')->nullable(false)->change();
            $table->dropColumn('moved_on_at');
        });
    }
};
