<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps with which agent an agent stopped, and what of its own ran then, until it goes on.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::table('agents', static function (Blueprint $table): void {
            $table->string('stopped_with_actor_id', 64)->nullable();
            $table->jsonb('stopped_processes')->default('[]');
        });

        Schema::table('agents', static function (Blueprint $table): void {
            $table->index('stopped_with_actor_id')->online();
        });
    }

    public function down(): void
    {
        Schema::table('agents', static function (Blueprint $table): void {
            $table->dropIndex(['stopped_with_actor_id']);
            $table->dropColumn(['stopped_with_actor_id', 'stopped_processes']);
        });
    }
};
