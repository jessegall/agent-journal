<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Support;

use App\Engine\Records\RecordReference;
use Domain\Automation\Dto\BoundedCheck;
use Domain\Automation\Support\AgentCheckRunner;
use Domain\Core\Agents\Models\Agent;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\LeavesTemporaryFolders;

#[TestSubject(AgentCheckRunner::class)]
final class AgentCheckRunnerTest extends EngineTestCase
{
    use LeavesTemporaryFolders;
    use RunsAgentChecks;

    public function test_the_secrets_of_a_check_that_was_cut_off_go_within_minutes(): void
    {
        $shared = storage_path('framework/testing/checks');

        config(['journal.accounts.driver_stdio_root' => $shared]);

        $this->assertLeftFoldersGo($shared, BoundedCheck::SECRETS_SECONDS_LIMIT, BoundedCheck::NAME_PREFIX);
    }

    public function test_only_the_user_who_owns_the_agent_runs_a_check_as_it(): void
    {
        $owner = $this->actor();
        $agent = $this->ownedAgent($owner);
        $target = RecordReference::to(Agent::class, $agent->id);
        $runner = $this->domain(AgentCheckRunner::class);

        $this->assertTrue($runner->allows($owner, $target));
        $this->assertTrue($runner->allows($owner, RecordReference::to(Agent::class, $agent->actor_id)));
        $this->assertFalse($runner->allows($this->newActor(), $target));
        $this->assertSame([$target->toText()], array_column($runner->choices($owner, $target), 'value'));
    }
}
