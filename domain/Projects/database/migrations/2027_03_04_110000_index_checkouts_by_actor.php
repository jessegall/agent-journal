<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    /**
     * Indexes an actor's checkouts in newest-first order, including ended checkouts.
     */
    public function up(): void
    {
        Schema::table('project_checkouts', static function (Blueprint $table): void {
            $table->index(['actor_id', 'id'])->online();
        });
    }

    /**
     * Drops the index of checkouts by actor.
     */
    public function down(): void
    {
        Schema::table('project_checkouts', static function (Blueprint $table): void {
            $table->dropIndex(['actor_id', 'id']);
        });
    }
};
