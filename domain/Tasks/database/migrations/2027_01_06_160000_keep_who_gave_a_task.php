<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps who gave a task to its holder, and counts the times it went to another, so a late return never takes it from
 * who has it since.
 */
return new class extends Migration
{
    /**
     * @return void
     */
    public function up(): void
    {
        Schema::table('tasks', static function (Blueprint $table): void {
            $table->ulid('giver_actor_id')->nullable();
            $table->unsignedInteger('holder_revision')->default(1);
        });
    }

    /**
     * @return void
     */
    public function down(): void
    {
        Schema::table('tasks', static function (Blueprint $table): void {
            $table->dropColumn(['giver_actor_id', 'holder_revision']);
        });
    }
};
