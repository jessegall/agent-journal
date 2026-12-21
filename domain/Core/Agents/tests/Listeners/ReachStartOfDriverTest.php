<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Drivers\Events\AgentContainerStarted;
use Domain\Core\Agents\Enums\StartStepStatus;
use Domain\Core\Agents\Listeners\ReachStartOfDriver;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Tests\Support\SeedsStarts;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(ReachStartOfDriver::class)]
final class ReachStartOfDriverTest extends EngineTestCase
{
    use SeedsStarts;

    public function test_a_running_container_brings_the_start_to_its_driver(): void
    {
        $agent = $this->agentStartingAt(StartStep::MakeContainer, $this->actor());

        event(new AgentContainerStarted($agent->actorId()));

        $this->assertSame([StartStep::StartDriver], $this->startOf($agent)->stepsThatAre(StartStepStatus::Running));
    }

    public function test_a_container_of_an_agent_that_starts_for_no_inbox_begins_no_start(): void
    {
        event(new AgentContainerStarted($this->actor()->actorId()));

        $this->assertFalse(AgentStart::query()->exists());
    }
}
