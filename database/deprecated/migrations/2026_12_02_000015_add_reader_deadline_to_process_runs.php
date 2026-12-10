<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When a run ended, how long its readers may still take before the waiting agent is answered without their result;
 * kept, so a reconnecting client waits for the same moment. Runs that ended before have none and wait no more.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('process_runs', function (Blueprint $table) {
            $table->timestampTz('reader_deadline_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('process_runs', function (Blueprint $table) {
            $table->dropColumn('reader_deadline_at');
        });
    }
};
