<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Preserves links saved under the former process record type.
 */
return new class extends Migration
{
    /**
     * Keeps both ends of a link under their current record types.
     */
    public function up(): void
    {
        $this->renameType('command', 'process');
    }

    /**
     * Restores the former type of linked processes.
     */
    public function down(): void
    {
        $this->renameType('process', 'command');
    }

    /**
     * Changes the record type wherever it appears in a link.
     */
    private function renameType(string $from, string $to): void
    {
        DB::table('record_links')->where('source_type', $from)->update(['source_type' => $to]);
        DB::table('record_links')->where('target_type', $from)->update(['target_type' => $to]);
    }
};
