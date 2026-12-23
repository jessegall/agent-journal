<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\Shell\Events\ProcessLineMeasured;
use Domain\Core\Agents\Events\AgentsWaitedInLine;
use Domain\Core\Agents\Listeners\NoticeProcessLine;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Agents\Tests\Support\SeedsProcessLines;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(NoticeProcessLine::class)]
final class NoticeProcessLineTest extends EngineTestCase
{
    use SeedsAssignments;
    use SeedsProcessLines;

    public function test_a_measured_line_reaches_the_main_agent_of_those_that_wait(): void
    {
        [$parent, $child] = $this->assignedFamily();
        $waiting = [$this->waitingAgent($parent->actorId, 9), $this->waitingAgent($child->actorId, 8)];

        $this->recordEvents();
        $this->app->make(NoticeProcessLine::class)->handle(new ProcessLineMeasured($waiting, []));

        $this->assertRaised(AgentsWaitedInLine::class);
    }
}
