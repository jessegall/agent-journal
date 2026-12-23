<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Renames the record type of processes already docked in a chat.
 */
return new class extends Migration
{
    /**
     * Keeps the docked records under the process type.
     */
    public function up(): void
    {
        DB::statement(<<<'SQL'
            UPDATE chat_dock_items
            SET record = 'process:' || substr(record, 9)
            WHERE record LIKE 'command:%'
            SQL);
    }

    /**
     * Restores the former type of docked processes.
     */
    public function down(): void
    {
        DB::statement(<<<'SQL'
            UPDATE chat_dock_items
            SET record = 'command:' || substr(record, 9)
            WHERE record LIKE 'process:%'
            SQL);
    }
};
