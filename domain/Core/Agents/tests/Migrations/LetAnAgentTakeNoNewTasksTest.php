<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Migrations;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Core/Agents/database/migrations/2027_02_20_100000_let_an_agent_take_no_new_tasks.php')]
final class LetAnAgentTakeNoNewTasksTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_an_agent_that_is_there_takes_new_tasks(): void
    {
        $this->actor();
        $actorId = $this->agentActor()->actorId();
        $migration = require base_path(
            'domain/Core/Agents/database/migrations/2027_02_20_100000_let_an_agent_take_no_new_tasks.php',
        );

        $migration->down();
        $migration->up();

        $this->assertTrue((bool) DB::table('agents')->where('actor_id', $actorId)->value('takes_new_tasks'));
    }
}
