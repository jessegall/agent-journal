<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * An agent is never removed: a deleted one keeps its row, sessions and history and carries the time it was deleted,
 * which replaces the hidden flag.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agents', function (Blueprint $table) {
            $table->timestampTz('deleted_at')->nullable();
        });

        DB::table('agents')->where('is_hidden', true)->update(['deleted_at' => now()]);

        Schema::table('agents', function (Blueprint $table) {
            $table->dropColumn('is_hidden');
        });
    }
};
