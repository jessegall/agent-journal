<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A process keeps where it came from: the shell of its agent, the driver that moved it to the background, the tool for it
 * or the journal itself.
 */
return new class extends Migration
{
    /**
     * Adds the column, and fills it for the processes there are: one in the background has a name, and one the tool or the
     * journal started has a place in the line.
     */
    public function up(): void
    {
        Schema::table('processes', static function (Blueprint $table): void {
            $table->string('source', 16)->default('shell');
        });

        DB::table('processes')->whereNotNull('name')->update([
            'source' => DB::raw("case when journal_work is not null then 'journal' when queue_order > 0 then 'tool' else 'moved' end"),
        ]);
    }

    /**
     * Drops it.
     */
    public function down(): void
    {
        Schema::table('processes', static function (Blueprint $table): void {
            $table->dropColumn('source');
        });
    }
};
