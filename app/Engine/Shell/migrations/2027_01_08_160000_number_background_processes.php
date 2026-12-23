<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Numbers the background processes already kept, oldest first.
 */
return new class extends Migration
{
    /**
     * Adds the number and advances its sequence past the backfill.
     */
    public function up(): void
    {
        Schema::table('processes', function (Blueprint $table): void {
            $table->bigInteger('number')->nullable();
        });

        DB::statement('CREATE SEQUENCE processes_number_seq OWNED BY processes.number');

        DB::statement(<<<'SQL'
            UPDATE processes
            SET number = ranked.number
            FROM (
                SELECT id, row_number() OVER (ORDER BY created_at, id) AS number
                FROM processes
                WHERE name IS NOT NULL
            ) AS ranked
            WHERE processes.id = ranked.id
            SQL);

        DB::statement(<<<'SQL'
            SELECT setval('processes_number_seq', COALESCE(max(number), 0) + 1, false)
            FROM processes
            SQL);

        DB::statement('CREATE UNIQUE INDEX processes_number_unique ON processes (number) WHERE number IS NOT NULL');
    }

    /**
     * Removes the number and its owned sequence.
     */
    public function down(): void
    {
        Schema::table('processes', function (Blueprint $table): void {
            $table->dropColumn('number');
        });
    }
};
