<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A process keeps the most memory it held and the number its agent expected, and by what the same command in the same
 * project is found again.
 */
return new class extends Migration
{
    /**
     * Adds the columns.
     */
    public function up(): void
    {
        Schema::table('processes', static function (Blueprint $table): void {
            $table->bigInteger('memory_bytes')->nullable();
            $table->boolean('is_memory_incomplete')->default(false);
            $table->integer('memory_megabytes')->nullable();
            $table->string('repeat_key', 64)->nullable();

            $table->index(['repeat_key', 'id']);
        });
    }

    /**
     * Drops them.
     */
    public function down(): void
    {
        Schema::table('processes', static function (Blueprint $table): void {
            $table->dropIndex(['repeat_key', 'id']);
            $table->dropColumn(['memory_bytes', 'is_memory_incomplete', 'memory_megabytes', 'repeat_key']);
        });
    }
};
