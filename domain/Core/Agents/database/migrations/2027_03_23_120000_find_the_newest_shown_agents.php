<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Finds the newest agents that still stand in the lists, which are few among all agents.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::table('agents', function (Blueprint $table): void {
            $table->index(['is_dismissed', 'number'])->online();
        });
    }

    public function down(): void
    {
        Schema::table('agents', function (Blueprint $table): void {
            $table->dropIndex(['is_dismissed', 'number']);
        });
    }
};
