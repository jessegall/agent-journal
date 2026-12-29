<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps of each run whether its turn failed.
 */
return new class extends Migration
{
    /**
     * @return void
     */
    public function up(): void
    {
        Schema::table('driver_runs', static function (Blueprint $table): void {
            $table->boolean('has_failed')->default(false);
        });
    }

    /**
     * @return void
     */
    public function down(): void
    {
        Schema::table('driver_runs', static function (Blueprint $table): void {
            $table->dropColumn('has_failed');
        });
    }
};
