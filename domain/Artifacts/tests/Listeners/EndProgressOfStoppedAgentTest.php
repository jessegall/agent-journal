<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Listeners;

use Domain\Artifacts\Listeners\EndProgressOfStoppedAgent;
use Domain\Artifacts\Tests\Support\MarksScreens;
use Domain\Core\Agents\Events\AgentGivenUp;
use Domain\Core\Agents\Events\AgentStopRequested;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(EndProgressOfStoppedAgent::class)]
final class EndProgressOfStoppedAgentTest extends EngineTestCase
{
    use MarksScreens;
    use SeedsInbox;

    public function test_stopping_the_agent_ends_its_mark_even_while_its_turn_goes_on(): void
    {
        [$agent, $id] = $this->markedArtifact();

        $this->workInRun($agent, $this->openInbox('Talk', [$agent])->id);

        event(new AgentStopRequested($agent->actorId()));

        $this->assertFalse($this->isWorkedOn($id));
    }

    public function test_an_agent_that_is_given_up_leaves_no_mark(): void
    {
        [$agent, $id] = $this->markedArtifact();

        event(new AgentGivenUp($agent->actorId(), [], []));

        $this->assertFalse($this->isWorkedOn($id));
    }

    public function test_stopping_another_agent_leaves_the_mark(): void
    {
        [, $id] = $this->markedArtifact();

        event(new AgentStopRequested($this->agentActor()->actorId()));

        $this->assertTrue($this->isWorkedOn($id));
    }
}
