<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Preserves waiting positions and numbers new queue entries in order.
 */
return new class extends Migration
{
    /**
     * Starts the queue sequence after the positions already assigned.
     */
    public function up(): void
    {
        DB::statement('CREATE SEQUENCE processes_queue_order_seq OWNED BY processes.queue_order');

        DB::statement(<<<'SQL'
            SELECT setval('processes_queue_order_seq', COALESCE(max(queue_order), 0) + 1, false)
            FROM processes
            SQL);
    }

    /**
     * Removes the queue sequence.
     */
    public function down(): void
    {
        DB::statement('DROP SEQUENCE processes_queue_order_seq');
    }
};
