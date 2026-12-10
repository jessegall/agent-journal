<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A message of a delegated job names its job, so a pair that holds several jobs keeps each job's history apart; every
 * other message names none.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->char('subagent_job_id', 26)->nullable();
            $table->index(['subagent_job_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndex(['subagent_job_id', 'id']);
            $table->dropColumn('subagent_job_id');
        });
    }
};
