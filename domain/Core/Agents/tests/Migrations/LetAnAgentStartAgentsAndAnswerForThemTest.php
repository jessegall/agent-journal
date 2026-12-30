<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Migrations;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(
    'domain/Core/Agents/database/migrations/2027_03_08_100000_let_an_agent_start_agents_and_answer_for_them.php',
)]
final class LetAnAgentStartAgentsAndAnswerForThemTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_an_agent_that_is_there_has_both_on(): void
    {
        $this->actor();

        $actorId = $this->agentActor()->actorId();

        $migration = require base_path(
            'domain/Core/Agents/database/migrations/'
                .'2027_03_08_100000_let_an_agent_start_agents_and_answer_for_them.php',
        );

        $migration->down();

        $migration->up();

        $agent = DB::table('agents')->where('actor_id', $actorId);

        $this->assertTrue((bool) $agent->value('starts_agents'));
        $this->assertTrue((bool) $agent->value('answers_child_questions'));
    }
}
