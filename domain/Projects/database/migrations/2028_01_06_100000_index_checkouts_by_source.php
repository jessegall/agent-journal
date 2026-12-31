<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    /**
     * Indexes checkouts by the storage they are made from and their status.
     */
    public function up(): void
    {
        Schema::table('project_checkouts', static function (Blueprint $table): void {
            $table->index(['source_id', 'status'])->online();
        });
    }

    /**
     * Drops the index of checkouts by source.
     */
    public function down(): void
    {
        Schema::table('project_checkouts', static function (Blueprint $table): void {
            $table->dropIndex(['source_id', 'status']);
        });
    }
};
