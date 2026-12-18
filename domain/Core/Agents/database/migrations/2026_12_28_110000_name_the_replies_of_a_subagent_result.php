<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Names the replies a subagent result still has to quote replies, as its state does.
     */
    public function up(): void
    {
        DB::statement(<<<'SQL'
            update actor_frames
            set data = ((data::jsonb - 'answers') || jsonb_build_object('replies', data::jsonb -> 'answers'))::json
            where type = 'agents.subagent_results' and data::jsonb -> 'answers' is not null
            SQL);
    }
};
