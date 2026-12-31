<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    /**
     * Indexes storage by status and type, for the round that looks for volumes waiting on a check.
     */
    public function up(): void
    {
        Schema::table('project_storage', static function (Blueprint $table): void {
            $table->index(['status', 'type'])->online();
        });
    }

    /**
     * Drops the index of storage by status.
     */
    public function down(): void
    {
        Schema::table('project_storage', static function (Blueprint $table): void {
            $table->dropIndex(['status', 'type']);
        });
    }
};
