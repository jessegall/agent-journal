<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Commands\RequestProcessReview\RequestProcessReviewCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Enums\ProcessorUse;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Events\ProcessReviewRequested;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\ProcessorTimeCache;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\MovesCommandsToBackground;

#[TestSubject(RequestProcessReviewCommand::class)]
final class RequestProcessReviewTest extends AgentContainerTestCase
{
    use MovesCommandsToBackground;

    public function test_the_request_holds_what_is_known_of_a_process(): void
    {
        $actorId = $this->workingAgent();
        $process = $this->startProcess();
        $times = $this->app->make(ProcessorTimeCache::class);
        $start = RecordShellSegmentSignalData::new(ShellSegmentSignal::Started, now()->getTimestamp(), 0);

        $this->dispatch(new RecordShellSegmentSignalCommand($process->id, $start));
        $this->travel(4)->minutes();
        $times->record($actorId, [$process->id => 1.0]);
        $this->travel(1)->minutes();
        $times->record($actorId, [$process->id => 2.0]);
        $this->recordEvents();
        $this->dispatch(new RequestProcessReviewCommand($process->id));

        $this->assertRaised(
            ProcessReviewRequested::class,
            static fn (ProcessReviewRequested $event): bool => $event->processId === $process->id
                && $event->stopsAfterMinutes === 60
                && ! $event->isRepeated
                && $event->activity->minutesRunning === 5
                && $event->activity->isOutputKnown
                && $event->activity->minutesSilent->isEmpty()
                && $event->activity->processorUse === ProcessorUse::Working,
        );

        $this->writeOutput($process, 'listening');
        $this->travelTo(now()->setTimestamp(time())->addMinutes(3));
        $this->recordEvents();
        $this->dispatch(new RequestProcessReviewCommand($process->id));

        $this->assertRaised(
            ProcessReviewRequested::class,
            static fn (ProcessReviewRequested $event): bool => $event->activity->minutesSilent->select(3)->isDefined(),
        );
    }

    public function test_the_output_of_a_moved_command_is_not_known(): void
    {
        $this->workingAgent();

        $moved = $this->moveCommandToBackground(DriverRun::query()->sole()->id);

        $this->recordEvents();
        $this->dispatch(new RequestProcessReviewCommand($moved->id));

        $this->assertTrue($moved->refresh()->asked_at->isDefined());
        $this->assertRaised(
            ProcessReviewRequested::class,
            static fn (ProcessReviewRequested $event): bool => $event->processId === $moved->id
                && $event->stopsAfterMinutes === 60
                && ! $event->activity->isOutputKnown
                && $event->activity->processorUse === ProcessorUse::Unknown,
        );
    }

    public function test_a_later_request_says_what_is_left_of_the_time_since_the_first(): void
    {
        $this->workingAgent();

        $process = $this->startProcess();

        $this->dispatch(new RequestProcessReviewCommand($process->id));
        $this->travel(20)->minutes();
        $this->recordEvents();
        $this->dispatch(new RequestProcessReviewCommand($process->id));

        $this->assertRaised(
            ProcessReviewRequested::class,
            static fn (ProcessReviewRequested $event): bool => $event->stopsAfterMinutes === 40 && $event->isRepeated,
        );
    }

    public function test_nothing_is_asked_about_a_command_that_ended(): void
    {
        $this->workingAgent();

        $moved = $this->moveCommandToBackground(DriverRun::query()->sole()->id);

        $this->dispatch(new FinishProcessCommand($moved->id, FinishProcessData::new(0)));

        $this->expectException(ProcessRefused::class);

        $this->dispatch(new RequestProcessReviewCommand($moved->id));
    }
}
