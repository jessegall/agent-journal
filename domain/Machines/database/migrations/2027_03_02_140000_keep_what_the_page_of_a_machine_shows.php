<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps since when the connection service is silent and the name of a removed machine, and finds quiet workers.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('machine_keys', static function (Blueprint $table): void {
            $table->timestampTz('silent_since')->nullable();
        });

        Schema::table('machine_log_lines', static function (Blueprint $table): void {
            $table->string('name', 60)->nullable();
        });

        Schema::table('machines', static function (Blueprint $table): void {
            $table->index('seen_until');
        });
    }

    public function down(): void
    {
        Schema::table('machines', static function (Blueprint $table): void {
            $table->dropIndex(['seen_until']);
        });

        Schema::table('machine_log_lines', static function (Blueprint $table): void {
            $table->dropColumn('name');
        });

        Schema::table('machine_keys', static function (Blueprint $table): void {
            $table->dropColumn('silent_since');
        });
    }
};
