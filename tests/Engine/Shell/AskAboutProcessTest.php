<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\AskAboutProcess\AskAboutProcessCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Enums\ProcessorUse;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Events\ProcessAskedAbout;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\ProcessorTimes;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\MovesCommandsToBackground;

#[CommandTest(AskAboutProcessCommand::class)]
final class AskAboutProcessTest extends AgentContainerTestCase
{
    use MovesCommandsToBackground;

    public function test_the_question_tells_what_is_known_of_a_process(): void
    {
        $actorId = $this->workingAgent();
        $process = $this->startProcess();
        $times = $this->app->make(ProcessorTimes::class);
        $start = RecordShellSegmentSignalData::new(ShellSegmentSignal::Started, now()->getTimestamp(), 0);

        $this->dispatch(new RecordShellSegmentSignalCommand($process->id, $start));
        $times->record($actorId, [$process->id => 1.0]);
        $this->travel(5)->minutes();
        $times->record($actorId, [$process->id => 2.0]);
        $this->recordEvents();
        $this->dispatch(new AskAboutProcessCommand($process->id));

        $this->assertRaised(
            ProcessAskedAbout::class,
            static fn (ProcessAskedAbout $asked): bool => $asked->processId === $process->id
                && $asked->stopsAfterMinutes->isEmpty()
                && $asked->signs->minutesRunning === 5
                && $asked->signs->isOutputKnown
                && $asked->signs->minutesSilent->isEmpty()
                && $asked->signs->processorUse === ProcessorUse::Working,
        );

        $this->writeOutput($process, 'listening');
        $this->travelTo(now()->setTimestamp(time())->addMinutes(3));
        $this->recordEvents();
        $this->dispatch(new AskAboutProcessCommand($process->id));

        $this->assertRaised(
            ProcessAskedAbout::class,
            static fn (ProcessAskedAbout $asked): bool => $asked->signs->minutesSilent->select(3)->isDefined(),
        );
    }

    public function test_the_question_about_a_moved_command_tells_when_it_is_stopped(): void
    {
        $this->workingAgent();

        $moved = $this->moveCommandToBackground(DriverRun::query()->sole()->id);

        $this->recordEvents();
        $this->dispatch(new AskAboutProcessCommand($moved->id));

        $this->assertTrue($moved->refresh()->asked_at->isDefined());
        $this->assertRaised(
            ProcessAskedAbout::class,
            static fn (ProcessAskedAbout $asked): bool => $asked->processId === $moved->id
                && $asked->stopsAfterMinutes->select(60)->isDefined()
                && ! $asked->signs->isOutputKnown
                && $asked->signs->processorUse === ProcessorUse::Unknown,
        );
    }

    public function test_nothing_is_asked_about_a_command_that_ended(): void
    {
        $this->workingAgent();

        $moved = $this->moveCommandToBackground(DriverRun::query()->sole()->id);

        $this->dispatch(new FinishProcessCommand($moved->id, FinishProcessData::new(0)));

        $this->expectException(ProcessRefused::class);

        $this->dispatch(new AskAboutProcessCommand($moved->id));
    }
}
