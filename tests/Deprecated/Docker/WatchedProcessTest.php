<?php

declare(strict_types=1);

namespace Tests\Deprecated\Docker;

use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Engine\Docker\Contracts\DockerService as Docker;
use App\Engine\Docker\Dtos\ContainerStart;
use App\Engine\Docker\Dtos\Mount;
use App\Deprecated\Drivers\AgentContainerService;
use App\Deprecated\Drivers\AgentImageService;
use App\Deprecated\Processes\Commands\StartProcess\StartProcessCommand;
use App\Deprecated\Processes\Enums\LifecycleStatus;
use App\Deprecated\Processes\Enums\OutputStream;
use App\Deprecated\Processes\Events\ProcessRunSpawned;
use App\Deprecated\Processes\StoredOutput;
use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Sessions\Commands\EndAgentSession\EndAgentSessionCommand;
use App\Deprecated\Sessions\Jobs\StopDepartingSession;
use App\Deprecated\Shell\Enums\ShellCommandGroup;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Deprecated\Docker\Fixtures\TestDriver;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;
use Tests\Deprecated\TestCase;

/**
 * A start_process command runs as one exec in its session's work container, beside the agent's turn, so it outlives
 * the turn: the handshake stays out of its output, standard output and error are kept apart, Docker's exit code ends
 * the run, and a stop ends its group and the run stopped.
 */
#[TimeLimit(seconds: 600, reason: 'A first run builds the test driver image; later runs reuse its cache.')]
final class WatchedProcessTest extends TestCase
{
    use RefreshHookDatabase;

    /**
     * A stop is seen within a heartbeat and terminate ends sleep at once, so the run ends well before this.
     */
    private const int STOP_SECOND_LIMIT = 15;

    private string|null $containerId = null;

    protected function setUp(): void
    {
        parent::setUp();

        // The command runs on the real agent daemon, which is reached over its socket.
        Http::allowStrayRequests(['http://docker/*']);
        config(['journal.processes.runner' => true]);
        config(['journal.drivers' => [TestDriver::class, ...config('journal.drivers')]]);
    }

    protected function tearDown(): void
    {
        if ($this->containerId !== null) {
            $this->app->make(Docker::class)->removeContainer($this->containerId);
        }

        $this->app->make(AgentContainerService::class)->endWork($this->journal->sessionOf('Builder'));

        parent::tearDown();
    }

    #[Test]
    public function the_command_runs_in_the_agents_container_and_its_output_and_exit_are_kept(): void
    {
        $this->journal->owner()->idleAgent('Builder')->startSession('Builder', 'Builder', TestDriver::KEY)
            ->holdSupervisorStarts();
        $this->journal->sessionOf('Builder')->runIn($this->startedContainer());

        $number = $this->journal->runAs('Builder', new StartProcessCommand(line: 'ls / /journal-missing', name: 'list two folders', group: ShellCommandGroup::Tool, projectSelectionKey: ProjectSelection::all()->key()))->get()->output;
        $run = $this->journal->superviseOutput($number)->runOfOutput($number);
        $piece = $run->segments()->sole();
        $stored = $this->app->make(StoredOutput::class);

        $this->assertSame([LifecycleStatus::Ended, 2], [$run->lifecycle, $piece->end_code]);
        $this->assertGreaterThan(1, $run->process_group_id);
        // ls names each folder it lists first, so the output starting with the first folder shows the handshake is gone.
        $this->assertStringStartsWith('/:', $stored->bytes($piece, OutputStream::Stdout));
        $this->assertStringContainsString('journal-missing', $stored->bytes($piece, OutputStream::Stderr));
    }

    #[Test]
    public function a_stop_ends_the_running_commands_group_and_the_run_ends_stopped(): void
    {
        $this->journal->owner()->idleAgent('Builder')->startSession('Builder', 'Builder', TestDriver::KEY)
            ->holdSupervisorStarts();
        $this->journal->sessionOf('Builder')->runIn($this->startedContainer());
        $number = $this->journal->runAs('Builder', new StartProcessCommand(line: 'sleep 300', name: 'wait five minutes', group: ShellCommandGroup::Tool, projectSelectionKey: ProjectSelection::all()->key()))->get()->output;
        $startedAt = microtime(true);

        $run = $this->journal->stopOutputAt($number, ProcessRunSpawned::class, 'owner-stop')
            ->superviseOutput($number)
            ->runOfOutput($number);

        $this->assertSame(LifecycleStatus::Stopped, $run->lifecycle);
        $this->assertLessThan(self::STOP_SECOND_LIMIT, microtime(true) - $startedAt);
    }

    #[Test]
    public function the_command_runs_in_the_sessions_work_container_outlives_its_turn_and_goes_with_the_session(): void
    {
        $this->journal->owner()->idleAgent('Builder')->startSession('Builder', 'Builder', TestDriver::KEY)
            ->holdSupervisorStarts();
        $turnContainer = $this->startedContainer();
        $this->journal->sessionOf('Builder')->runIn($turnContainer);
        $number = $this->journal->runAs('Builder', new StartProcessCommand(line: 'sleep 3', name: 'wait three seconds', group: ShellCommandGroup::Tool, projectSelectionKey: ProjectSelection::all()->key()))->get()->output;
        $this->app->make(Docker::class)->removeContainer($turnContainer);
        $this->containerId = null;

        $run = $this->journal->superviseOutput($number)->runOfOutput($number);
        $piece = $run->segments()->sole();
        $work = $this->app->make(Docker::class)->inspectNamed("journal-work-{$run->initiating_session_id}");

        $this->assertSame([LifecycleStatus::Ended, 0], [$run->lifecycle, $piece->end_code]);
        $this->assertSame($work?->id, $run->container_id);
        $this->assertNotSame($turnContainer, $run->container_id);
        $temporary = new Mount("journal-tmp-{$run->initiating_session_id}", '/tmp', false);
        $this->assertTrue(array_any($work->mounts, $temporary->isReportedAs(...)));

        Queue::fake([StopDepartingSession::class]);
        $this->journal->asOwner(new StopAgentCommand($this->journal->sessionOf('Builder')->agent_id));
        $this->journal->asSystem(new EndAgentSessionCommand($run->watchingSessionId()));

        $this->assertNull($this->app->make(Docker::class)->inspectNamed("journal-work-{$run->initiating_session_id}"));
    }

    private function startedContainer(): string
    {
        $docker = $this->app->make(Docker::class);
        $image = $this->app->make(AgentImageService::class)->prepare($this->app->make(TestDriver::class));
        $docker->buildImage($image);
        $this->containerId = $docker->startContainer(new ContainerStart(
            $image->name(),
            'journal-watched-test-'.Str::lower(Str::random(8)),
            ['/usr/bin/sleep', '300'],
        ))->id;

        return $this->containerId;
    }
}
