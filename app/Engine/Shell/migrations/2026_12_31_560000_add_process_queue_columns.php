<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps when a process started and the order in which waiting processes were added.
 */
return new class extends Migration
{
    /**
     * Adds the queue columns and preserves the start time of existing processes.
     */
    public function up(): void
    {
        Schema::table('processes', function (Blueprint $table): void {
            $table->timestampTz('started_at')->nullable();
            $table->unsignedBigInteger('queue_order')->default(0);
            $table->index(['status', 'queue_order']);
        });

        DB::statement('update processes set started_at = created_at');
    }
};
