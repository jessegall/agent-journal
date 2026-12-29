<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\TestExtension\Commands\StopNotesAgent\StopNotesAgentCommand;
use Domain\TestExtension\Data\StopNotesAgentData;
use Domain\TestExtension\TestExtensionDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StopNotesAgentCommand::class)]
final class StopNotesAgentTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_user_the_agent_does_not_work_for_cannot_stop_it(): void
    {
        $this->actor();
        $agent = Agent::query()->where('actor_id', $this->agentActor()->actorId())->sole();
        $this->current()->actAs($this->newActor());

        $this->assertThrows(
            fn () => $this->dispatch(new StopNotesAgentCommand(new StopNotesAgentData($agent->id))),
            AgentRefused::class,
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
