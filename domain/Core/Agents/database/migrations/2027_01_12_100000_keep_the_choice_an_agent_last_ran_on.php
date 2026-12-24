<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps the account, model and effort the last turn of each agent ran on, which for an agent that ran before are
     * those it has now. An agent in a terminal changes them there, so it has none.
     */
    public function up(): void
    {
        Schema::table('agents', static function (Blueprint $table): void {
            $table->jsonb('used_choice')->nullable();
        });

        DB::statement(<<<'SQL'
            update agents set used_choice = json_build_object(
                'accountId', accounts.id,
                'provider', accounts.provider,
                'model', agents.model,
                'effort', agents.effort
            )
            from accounts
            where accounts.id = agents.account_id
                and agents.driver not like '%.terminal'
                and exists (select 1 from agent_sessions where agent_sessions.actor_id = agents.actor_id)
            SQL);
    }
};
