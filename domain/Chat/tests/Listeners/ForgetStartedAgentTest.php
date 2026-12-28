<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\Some;
use Domain\Chat\Broadcasts\StartedAgentStepShown;
use Domain\Chat\Listeners\ForgetStartedAgent;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ForgetStartedAgent::class)]
final class ForgetStartedAgentTest extends EngineTestCase
{
    use SeedsAssignments;
    use SeedsToolCalls;

    public function test_the_steps_of_an_agent_that_gets_a_parent_reach_its_owner_from_then_on(): void
    {
        $owner = $this->actor();
        $agent = $this->agentOn($this->codexAccount('Agents'));
        $runId = $this->startChatRun($agent, $this->openInbox('Talk', [$owner, $agent])->id);

        Event::fake([StartedAgentStepShown::class]);

        $this->useTool($runId, 'Read', ToolType::Read);

        Event::assertNotDispatched(StartedAgentStepShown::class);

        $this->assignedFamily(new Some($agent));
        $this->useTool($runId, 'Read', ToolType::Read);

        Event::assertDispatched(
            StartedAgentStepShown::class,
            static fn (StartedAgentStepShown $shown): bool => $shown->userId === $owner->actorId(),
        );
    }
}
