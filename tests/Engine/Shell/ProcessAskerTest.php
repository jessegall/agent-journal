<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Commands\UpdateProcess\UpdateProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Data\UpdateProcessData;
use App\Engine\Shell\Enums\ProcessType;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessAsker;
use App\Engine\Shell\ProcessQueue;
use App\Engine\Shell\Resources\ProcessResource;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\Tests;
use Tests\Support\MovesCommandsToBackground;

#[Tests(ProcessAsker::class)]
final class ProcessAskerTest extends AgentContainerTestCase
{
    use MovesCommandsToBackground;

    public function test_the_agent_is_asked_after_every_five_minutes_a_process_runs(): void
    {
        $this->workingAgent();

        $process = $this->runningProcess();

        $this->travel(4)->minutes();
        $this->assertSame([], $this->askedInRound());

        $this->travel(80)->seconds();
        $this->assertSame([$process->id], $this->askedInRound());
        $this->assertSame([], $this->askedInRound());

        $this->travel(4)->minutes();
        $this->assertSame([], $this->askedInRound());

        // Ten minutes after its start, not five after the last question, which came some seconds late.
        $this->travel(40)->seconds();
        $this->assertSame([$process->id], $this->askedInRound());
    }

    public function test_a_command_the_driver_moved_to_the_background_is_asked_about_as_well(): void
    {
        $this->workingAgent();

        $moved = $this->moveCommandToBackground(DriverRun::query()->sole()->id);

        $this->travel(5)->minutes();
        $this->assertSame([$moved->id], $this->askedInRound());
    }

    public function test_the_time_a_process_waits_in_line_does_not_count(): void
    {
        $this->workingAgent();
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));

        $first = $this->runningProcess();
        $second = $this->startProcess();

        $this->travel(30)->minutes();
        $this->assertSame([$first->id], $this->askedInRound());

        $this->dispatch(new FinishProcessCommand($first->id, FinishProcessData::new(0)));
        $this->reportStart($second->id);
        $this->travel(4)->minutes();
        $this->assertSame([], $this->askedInRound());

        $this->travel(1)->minutes();
        $this->assertSame([$second->id], $this->askedInRound());
    }

    public function test_nothing_is_asked_about_a_process_that_ended_or_one_that_is_a_server(): void
    {
        $this->workingAgent();

        $ended = $this->runningProcess();
        $server = $this->runningProcess();

        $this->travel(5)->minutes();
        $this->assertSame([$ended->id, $server->id], $this->askedInRound());

        $this->dispatch(new FinishProcessCommand($ended->id, FinishProcessData::new(0)));
        $this->dispatch(new UpdateProcessCommand($server->id, UpdateProcessData::new(ProcessType::Server)));
        $this->travel(5)->hours();
        $this->assertSame([], $this->askedInRound());
    }

    public function test_the_setting_changes_the_time(): void
    {
        $this->workingAgent();
        $this->dispatch(new UpdateSettingCommand(ProcessAsker::ASK_EVERY_MINUTES, 12));

        $process = $this->runningProcess();

        $this->travel(11)->minutes();
        $this->assertSame([], $this->askedInRound());

        $this->travel(1)->minutes();
        $this->assertSame([$process->id], $this->askedInRound());
    }

    /**
     * Starts a process whose program reported its start.
     */
    private function runningProcess(): ProcessResource
    {
        $process = $this->startProcess();

        $this->reportStart($process->id);

        return $process;
    }

    /**
     * Records that the program of the process started now.
     */
    private function reportStart(string $processId): void
    {
        $start = RecordShellSegmentSignalData::new(ShellSegmentSignal::Started, now()->getTimestamp(), 0);

        $this->dispatch(new RecordShellSegmentSignalCommand($processId, $start));

        $this->assertTrue(Process::query()->findOrFail($processId)->started_at->isDefined());
    }

    /**
     * Runs the round of every minute, and gives the processes it asked about.
     *
     * @phpstan-impure
     *
     * @return list<string>
     */
    private function askedInRound(): array
    {
        $before = $this->askTimes();

        $this->app->make(ProcessAsker::class)();

        return array_keys(array_diff_assoc($this->askTimes(), $before));
    }

    /**
     * When the agent was last asked about each process it was asked about, by the id of the process.
     *
     * @return array<string, string>
     */
    private function askTimes(): array
    {
        return Process::query()->whereNotNull('asked_at')->oldest('id')->get()
            ->mapWithKeys(static fn (Process $process): array => [$process->id => $process->asked_at->get()])
            ->all();
    }
}
