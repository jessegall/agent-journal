<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Drivers\Codex\ExecDriver;
use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Commands\GoOnAfterStop\GoOnAfterStopCommand;
use Domain\Core\Agents\Events\AgentGoesOnAfterStop;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Domain\Core\Agents\Tests\Support\StopsFamilies;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GoOnAfterStopCommand::class)]
final class GoOnAfterStopTest extends EngineTestCase
{
    use StartsBackgroundProcesses;
    use StopsFamilies;

    public function test_stop_and_go_on_has_each_level_go_on_once_and_a_done_one_stays_done(): void
    {
        Queue::fake([DeliverNotice::class, StartWithNotice::class]);
        $this->actor();

        [$parent, $child] = $this->assignedFamily();
        $grandchild = $this->childOf($child);
        $done = $this->childOf($parent);

        $this->turnOf($parent, ExecDriver::class);
        $this->turnOf($child, ExecDriver::class);
        $this->turnOf($grandchild, ExecDriver::class);
        $this->stopTurnOf($parent);

        $this->promptTo($parent);

        $this->assertGoesOn($child);
        $this->assertStringNotContainsString($this->line(), $this->nextToolOf($grandchild));
        $this->assertStringNotContainsString($this->line(), $this->nextToolOf($done));

        $this->promptTo($child);
        $this->assertGoesOn($grandchild);

        $this->recordEvents();
        $this->promptTo($parent);
        $this->promptTo($child);

        $this->assertNotRaised(AgentGoesOnAfterStop::class);
    }

    public function test_one_a_person_wrote_to_goes_on_by_itself_and_is_not_started_again(): void
    {
        Queue::fake([DeliverNotice::class, StartWithNotice::class]);
        $this->actor();

        [$parent, $child] = $this->assignedFamily();

        $this->turnOf($parent, ExecDriver::class);
        $this->turnOf($child, ExecDriver::class);
        $this->stopTurnOf($parent);

        $this->promptTo($child);

        $this->assertSame('', $this->stoppedWith($child));

        $this->recordEvents();
        $this->promptTo($parent);

        $this->assertNotRaised(AgentGoesOnAfterStop::class);
    }

    public function test_the_line_names_the_processes_that_ended_since_the_stop(): void
    {
        Queue::fake([DeliverNotice::class, StartWithNotice::class]);
        $this->actor();
        $this->mockLauncher()->shouldIgnoreMissing();

        [$parent, $child] = $this->assignedFamily();

        $this->turnOf($parent, ExecDriver::class);
        $this->turnOf($child, ExecDriver::class);

        $endedId = $this->backgroundProcessOf($child, 'tests', 'login tests', 'npm test');
        $this->backgroundProcessOf($child, 'tests', 'dev server', 'npm run dev');

        $this->stopTurnOf($parent);
        $this->finishProcess($endedId, 1);
        $this->promptTo($parent);

        $line = $this->nextToolOf($child);

        $this->assertStringContainsString('login tests', $line);
        $this->assertStringNotContainsString('dev server', $line);
    }

    /**
     * Asserts the agent is told at its next tool to go on.
     */
    private function assertGoesOn(Actor $agent): void
    {
        $this->assertStringContainsString($this->line(), $this->nextToolOf($agent));
    }

    /**
     * The start of the line an agent that may go on is told.
     */
    private function line(): string
    {
        return __('agents.prompts.go_on_after_stop');
    }

    /**
     * What the agent is told at its next tool.
     */
    private function nextToolOf(Actor $agent): string
    {
        return $this->toolRequestOf($agent)->context->getOrElse('');
    }
}
