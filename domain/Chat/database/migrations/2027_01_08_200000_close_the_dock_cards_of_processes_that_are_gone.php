<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Closes the open cards of commands that are no longer kept, which showed nothing and still took a place in the dock.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            UPDATE chat_dock_items
            SET closed_at = now(), updated_at = now(), version = version + 1
            WHERE closed_at IS NULL
                AND record LIKE 'process:%'
                AND NOT EXISTS (SELECT 1 FROM processes WHERE processes.id = substr(chat_dock_items.record, 9))
            SQL);
    }

    /**
     * Leaves the cards closed: they have no command to show.
     */
    public function down(): void {}
};
