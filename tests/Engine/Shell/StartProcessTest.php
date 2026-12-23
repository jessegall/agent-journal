<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Events\BackgroundProcessEnded;
use App\Engine\Shell\Jobs\StartProcess;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use App\Engine\Shell\Resources\ProcessResource;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Queue;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\EngineTest;

/**
 * The start of a command in the container of its agent, against the Docker mock.
 */
#[EngineTest(StartProcess::class)]
final class StartProcessTest extends AgentContainerTestCase
{
    public function test_a_command_that_leaves_the_line_after_the_turn_of_its_agent_ended_starts_in_its_container(): void
    {
        $this->workingAgent();
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));

        $first = $this->startProcess('npm run lint');
        $waiting = $this->startProcess('npm test');

        $this->dispatch(new EndDriverRunCommand(DriverRun::query()->sole()->id));
        $this->assertSame([1, 0], [$this->startsOf($first), $this->startsOf($waiting)]);

        $end = RecordShellSegmentSignalData::new(ShellSegmentSignal::Stopped, microtime(true), 0);
        $this->dispatch(new RecordShellSegmentSignalCommand($first->id, $end));

        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($waiting->id)->status);
        $this->assertContains($waiting->id, $this->lastExec()->command);
    }

    public function test_a_start_docker_did_not_take_is_tried_again_on_the_queue(): void
    {
        $this->workingAgent();
        $process = $this->startWithoutDocker();

        Queue::assertPushed(
            StartProcess::class,
            static fn (StartProcess $again): bool => $again->processId === $process->id && $again->attempt === 2,
        );

        $this->docker->detachedRunner = null;
        $this->docker->execs = [];

        $this->startAgain($process);

        $this->assertContains($process->id, $this->lastExec()->command);
        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($process->id)->status);
    }

    public function test_a_start_that_did_reach_the_container_is_not_given_a_second_time(): void
    {
        $this->workingAgent();
        $process = $this->startWithoutDocker();

        $this->markStarted($process);
        $this->docker->execs = [];
        $this->startAgain($process);

        $this->assertSame([], $this->docker->execs);
    }

    public function test_a_start_that_keeps_failing_ends_the_process_with_the_reason(): void
    {
        $this->workingAgent();
        $this->recordEvents();
        $this->breakDocker();

        $started = $this->startProcess();
        $process = Process::query()->findOrFail($started->id);

        $this->assertSame(3, $this->startsOf($started));
        $this->assertSame(ProcessStatus::Finished, $process->status);
        $this->assertSame(__('core.engine.shell.start_lost'), $process->output->get());
        $this->assertRaised(
            BackgroundProcessEnded::class,
            static fn (BackgroundProcessEnded $ended): bool => $ended->processId === $process->id,
        );
    }

    /**
     * Starts a process while Docker is away, with the next try left on the queue.
     */
    private function startWithoutDocker(): ProcessResource
    {
        Queue::fake([StartProcess::class]);

        $this->breakDocker();

        return $this->startProcess();
    }

    /**
     * How often the start of the process was given to its container.
     */
    private function startsOf(ProcessResource $process): int
    {
        $starts = array_filter(
            $this->docker->execs,
            static fn (array $exec): bool => in_array($process->id, $exec['start']->command, strict: true),
        );

        return count($starts);
    }

    /**
     * Runs the second try of the start.
     */
    private function startAgain(ProcessResource $process): void
    {
        $this->app->call(new StartProcess($process->id, attempt: 2)->handle(...));
    }

    /**
     * Has Docker fail each command it has to run.
     */
    private function breakDocker(): void
    {
        $this->docker->detachedRunner = static fn (): never => throw new ConnectionException('cURL error 7');
    }
}
