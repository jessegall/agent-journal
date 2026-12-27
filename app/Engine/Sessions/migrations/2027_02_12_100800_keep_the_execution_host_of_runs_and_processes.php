<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps the execution host of a run and separates its processes into that host's queue.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('driver_runs', static function (Blueprint $table): void {
            $table->ulid('execution_host')->nullable()->index();
        });

        Schema::table('processes', static function (Blueprint $table): void {
            $table->ulid('execution_host')->nullable();

            $table->index(['execution_host', 'status', 'queue_order']);
        });
    }

    public function down(): void
    {
        Schema::table('processes', static function (Blueprint $table): void {
            $table->dropIndex(['execution_host', 'status', 'queue_order']);
            $table->dropColumn('execution_host');
        });

        Schema::table('driver_runs', static function (Blueprint $table): void {
            $table->dropColumn('execution_host');
        });
    }
};
