<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use Domain\Core\Agents\Commands\AwaitProcess\AwaitProcessCommand;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Jobs\LeftReadingCommandCleanup;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LeftReadingCommandCleanup::class)]
final class LeftReadingCommandCleanupTest extends EngineTestCase
{
    use SeedsAssignments;
    use StartsBackgroundProcesses;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_five_minutes_after_the_report_a_reading_command_stops_and_a_build_goes_on(): void
    {
        [, $child, $inboxId] = $this->assignedFamily();
        [$reading, $building] = $this->commandsOf($child, $inboxId);

        $this->endTurnsOf($child);
        $this->asActor($child, fn (): string => $this->write($inboxId, 'The routes are ready.'));
        $this->travel(4)->minutes();
        $this->runJob();

        $this->assertTrue($this->isPending($reading));

        $this->travel(2)->minutes();
        $this->runJob();

        $this->assertFalse($this->isPending($reading));
        $this->assertSame(StopReason::CleanedUp, Process::query()->findOrFail($reading)->stop_reason->get());
        $this->assertTrue($this->isPending($building));
        Queue::assertNotPushed(DeliverNotice::class);
    }

    public function test_one_without_a_report_or_that_waits_for_a_command_keeps_what_it_reads(): void
    {
        [, $child, $inboxId] = $this->assignedFamily();
        [$reading, $building] = $this->commandsOf($child, $inboxId);

        $this->endTurnsOf($child);
        $this->travel(6)->minutes();
        $this->runJob();

        $this->assertTrue($this->isPending($reading));

        $this->sessionStartOf($child);
        $this->asActor($child, fn (): mixed => $this->dispatch(new AwaitProcessCommand($building, new Some($inboxId))));
        $this->asActor($child, fn (): string => $this->write($inboxId, 'The routes are ready.'));
        $this->endTurnsOf($child);
        $this->travel(6)->minutes();
        $this->runJob();

        $this->assertTrue($this->isPending($reading));
    }

    /**
     * Has the agent run a search and a build, and gives their ids.
     *
     * @return array{string, string}
     */
    private function commandsOf(Actor $agent, string $inboxId): array
    {
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 3));

        return [
            $this->backgroundProcessOf($agent, $inboxId, 'search', 'grep -r routes app'),
            $this->backgroundProcessOf($agent, $inboxId, 'build', 'npm run build'),
        ];
    }

    private function runJob(): void
    {
        $this->forgetSharedServices();
        $this->app->call([new LeftReadingCommandCleanup(), 'handle']);
    }

    private function isPending(string $processId): bool
    {
        return Process::query()->findOrFail($processId)->status->isPending();
    }
}
