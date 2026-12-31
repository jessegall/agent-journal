<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps in which chat the message a task waits for stands, so the waits of one chat are found without reading messages.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::table('task_waits', static function (Blueprint $table): void {
            $table->ulid('inbox_id')->nullable();
        });

        Schema::table('task_waits', static function (Blueprint $table): void {
            $table->index(['type', 'inbox_id', 'is_met'])->online();
        });
    }

    public function down(): void
    {
        Schema::table('task_waits', static function (Blueprint $table): void {
            $table->dropIndex(['type', 'inbox_id', 'is_met']);
            $table->dropColumn('inbox_id');
        });
    }
};
