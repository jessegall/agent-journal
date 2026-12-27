<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\ProcessQueue;
use App\Engine\States\Commands\ListenEvent\ListenEventCommand;
use Domain\Core\Agents\Events\AgentsWaitedInLine;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\States\ProcessLineState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProcessLineState::class)]
final class ProcessLineStateTest extends EngineTestCase
{
    use SeedsAccounts;

    /**
     * The actor of the main agent.
     */
    private string $actorId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([DeliverNotice::class]);

        $this->actorId = $this->agentActor()->actorId();
    }

    public function test_the_agent_is_warned_at_fifteen_minutes_and_again_once_the_wait_has_doubled(): void
    {
        $this->assertSame([], $this->warningsAfter(4, 14));
        $this->assertSame(['line of 16'], $this->warningsAfter(16));
        $this->assertSame(['line of 16'], $this->warningsAfter(20, 31));
        $this->assertSame(['line of 16', 'line of 32'], $this->warningsAfter(32, 50, 63));
        $this->assertSame(['line of 16', 'line of 32', 'line of 64'], $this->warningsAfter(64));
    }

    public function test_a_line_after_one_that_was_gone_starts_from_the_beginning(): void
    {
        $this->assertSame(['line of 41'], $this->warningsAfter(40, 41));

        $this->travel(4)->minutes();

        $this->assertSame(['line of 41', 'line of 18'], $this->warningsAfter(16, 17, 18, 19));
    }

    public function test_the_setting_changes_when_the_first_warning_comes(): void
    {
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::WARN_AFTER_MINUTES, 30));

        $this->assertSame([], $this->warningsAfter(16, 29));
        $this->assertSame(['line of 30'], $this->warningsAfter(30));
    }

    /**
     * Measures the line once for each number of minutes, and gives every warning the agent has had by then.
     *
     * @phpstan-impure
     *
     * @param  int  ...$minutes
     * @return list<string>
     */
    private function warningsAfter(int ...$minutes): array
    {
        foreach ($minutes as $waited) {
            $event = new AgentsWaitedInLine($this->actorId, '7', $waited, "line of {$waited}");

            $this->dispatch(new ListenEventCommand($this->actorId, $event));
        }

        return Queue::pushed(DeliverNotice::class)
            ->map(static fn (DeliverNotice $job): string => $job->notice)
            ->values()
            ->all();
    }
}
