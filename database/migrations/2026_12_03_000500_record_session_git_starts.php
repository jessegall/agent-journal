<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A session in a project records the Git commit and branch its folder was on when it started, once, so a linked
 * checkout is made at that commit; an older session keeps none, as today's HEAD never stands in for its start.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agent_sessions', function (Blueprint $table): void {
            $table->timestampTz('git_observed_at')->nullable();
            $table->string('start_commit', 64)->nullable();
            $table->string('start_branch')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('agent_sessions', function (Blueprint $table): void {
            $table->dropColumn(['git_observed_at', 'start_commit', 'start_branch']);
        });
    }
};
