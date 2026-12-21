<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds when a task was last started; a task started before this has no moment.
 */
return new class extends Migration
{
    /**
     * @return void
     */
    public function up(): void
    {
        Schema::table('tasks', static function (Blueprint $table): void {
            $table->timestampTz('started_at')->nullable();
        });
    }

    /**
     * @return void
     */
    public function down(): void
    {
        Schema::table('tasks', static function (Blueprint $table): void {
            $table->dropColumn('started_at');
        });
    }
};
