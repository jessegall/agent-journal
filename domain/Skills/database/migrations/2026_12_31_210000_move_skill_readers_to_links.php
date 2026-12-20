<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Makes each agent that read a skill a link from the agent to the skill, as every record an agent read is, and drops the
 * table of readers.
 */
return new class extends Migration
{
    public function up(): void
    {
        $readings = DB::table('skill_readers')
            ->join('agents', 'agents.actor_id', '=', 'skill_readers.actor_id')
            ->orderBy('skill_readers.id')
            ->get(
                ['agents.id as agent_id', 'skill_readers.actor_id', 'skill_readers.skill_id', 'skill_readers.read_at'],
            );

        foreach ($readings as $reading) {
            DB::table('record_links')->insertOrIgnore([
                'id' => strtolower((string) Str::ulid()),
                'actor_id' => $reading->actor_id,
                'source_type' => 'agent',
                'source_id' => $reading->agent_id,
                'target_type' => 'skill',
                'target_id' => $reading->skill_id,
                'created_at' => $reading->read_at,
                'updated_at' => $reading->read_at,
            ]);
        }

        Schema::drop('skill_readers');
    }
};
