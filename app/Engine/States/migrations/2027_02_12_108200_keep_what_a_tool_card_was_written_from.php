<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Each card keeps a digest of the run and the states it was written from, so it is only worked out anew when one of those
 * changed; one from before has none and is written once more.
 */
return new class extends Migration
{
    /**
     * Adds the column.
     */
    public function up(): void
    {
        Schema::table('tool_cards', function (Blueprint $table): void {
            $table->char('source_digest', 40)->nullable();
        });
    }

    /**
     * Drops the column.
     */
    public function down(): void
    {
        Schema::table('tool_cards', function (Blueprint $table): void {
            $table->dropColumn('source_digest');
        });
    }
};
