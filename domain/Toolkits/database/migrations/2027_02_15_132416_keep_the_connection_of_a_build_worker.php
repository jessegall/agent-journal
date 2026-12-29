<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An attempt at a build keeps the name of its worker's connection to the database, so a worker that died is seen at once.
 * Attempts from before have none and end when their time is up.
 */
return new class extends Migration
{
    /**
     * Adds the name.
     */
    public function up(): void
    {
        Schema::table('toolkit_attempts', static function (Blueprint $table): void {
            $table->string('worker_connection')->nullable();
        });
    }

    /**
     * Drops the name.
     */
    public function down(): void
    {
        Schema::table('toolkit_attempts', static function (Blueprint $table): void {
            $table->dropColumn('worker_connection');
        });
    }
};
