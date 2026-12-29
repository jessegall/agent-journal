<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Each card notes the form it was written in; one from before has none and is written anew.
 */
return new class extends Migration
{
    /**
     * Adds the column.
     */
    public function up(): void
    {
        Schema::table('tool_cards', function (Blueprint $table): void {
            $table->char('form', 40)->nullable();
        });
    }

    /**
     * Drops the column.
     */
    public function down(): void
    {
        Schema::table('tool_cards', function (Blueprint $table): void {
            $table->dropColumn('form');
        });
    }
};
