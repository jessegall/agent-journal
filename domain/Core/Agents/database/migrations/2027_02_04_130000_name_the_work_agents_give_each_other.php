<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The states of an agent that gives or gets work, by the type their frames had.
     */
    private const array STATE_TYPES = [
        'agents.subagent' => 'agents.given_work',
        'agents.subagent_results' => 'agents.work_reports',
        'agents.subagent_notice' => 'agents.silent_agents',
    ];

    /**
     * Names what agents write each other about work, how an agent was started, and the states of both, after the work.
     */
    public function up(): void
    {
        Schema::rename('subagent_messages', 'work_messages');

        Schema::table('work_messages', static function (Blueprint $table): void {
            $table->renameColumn('is_by_subagent', 'is_by_assignee');
        });

        Schema::table('agents', static function (Blueprint $table): void {
            $table->renameColumn('subagent_type', 'start_type');
        });

        foreach (self::STATE_TYPES as $before => $after) {
            DB::table('actor_frames')->where('type', $before)->update(['type' => $after]);
        }
    }
};
