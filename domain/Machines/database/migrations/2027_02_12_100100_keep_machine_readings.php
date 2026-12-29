<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps the latest report from a connected machine and the worker that sent it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('machines', static function (Blueprint $table): void {
            $table->char('worker_id', 32)->nullable();
            $table->timestampTz('duplicate_until')->nullable();
            $table->jsonb('drivers')->default('[]');
            $table->unsignedBigInteger('memory_megabytes')->default(0);
            $table->unsignedBigInteger('free_memory_megabytes')->default(0);
            $table->unsignedBigInteger('free_disk_megabytes')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('machines', static function (Blueprint $table): void {
            $table->dropColumn([
                'worker_id', 'duplicate_until', 'drivers', 'memory_megabytes',
                'free_memory_megabytes', 'free_disk_megabytes',
            ]);
        });
    }
};
