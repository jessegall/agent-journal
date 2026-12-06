<?php

declare(strict_types=1);

namespace Tests\Docker;

use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Bus\Routines\Jobs\ResumeRoutine;
use App\Bus\Routines\RoutineRunner;
use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\ContainerStart;
use App\Docker\Dtos\Mount;
use App\Drivers\AgentImageService;
use App\Drivers\Routines\Data\SessionInput;
use App\Drivers\Routines\SessionWorkHost;
use App\Processes\Commands\StartProcess\StartProcessCommand;
use App\Processes\Enums\LifecycleStatus;
use App\Processes\Enums\OutputStream;
use App\Processes\Events\ProcessRunSpawned;
use App\Processes\StoredOutput;
use App\Sessions\Commands\EndAgentSession\EndAgentSessionCommand;
use App\Sessions\Jobs\StopDepartingSession;
use App\Shell\Enums\ShellCommandGroup;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Docker\Fixtures\TestDriver;
use Tests\Support\CommitsHookRecords;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\TestCase;

/**
 * A start_process command runs as one exec in its session's work container, beside the agent's turn, so it outlives
 * the turn: the handshake stays out of its output, standard output and error are kept apart, Docker's exit code ends
 * the run, and a stop ends its group and the run stopped.
 */
#[TimeLimit(seconds: 600, reason: 'A first run builds the test driver image; later runs reuse its cache.')]
final class WatchedProcessTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * A stop is seen within a heartbeat and terminate ends sleep at once, so the run ends well before this.
     */
    private const int STOP_SECOND_LIMIT = 15;

    private string|null $containerId = null;

    protected const array TABLES = [
        'workflows',
        'workflow_history',
        'routine_updates',
        'routine_attempts',
        'routine_command_receipts',
    ];

    private string|null $workRun = null;

    protected function setUp(): void
    {
        parent::setUp();

        // The command runs on the real agent daemon, which is reached over its socket.
        Http::allowStrayRequests(['http://docker/*']);
        config([
            'journal.processes.runner' => true,
            'routines.enabled' => true,
            'journal.docker.installation_id' => '1c26762a-ca48-4225-a551-382bbe8918c8',
            'journal.docker.daemon_id' => $this->app->make(DockerApi::class)->daemonId(),
        ]);
        Queue::fake([ResumeRoutine::class]);
        config(['journal.drivers' => [TestDriver::class, ...config('journal.drivers')]]);
    }

    protected function tearDown(): void
    {
        if ($this->containerId !== null) {
            $this->app->make(DockerApi::class)->removeContainer($this->containerId);
        }

        $work = $this->journal->sessionOf('Builder')->work_container_id;

        if ($work !== null) {
            $this->app->make(DockerApi::class)->removeContainer($work);
        }

        parent::tearDown();
    }

    #[Test]
    public function the_command_runs_in_the_agents_container_and_its_output_and_exit_are_kept(): void
    {
        $this->journal->owner()->idleAgent('Builder')->startSession('Builder', 'Builder', TestDriver::KEY)
            ->holdSupervisorStarts();
        $this->journal->sessionOf('Builder')->runIn($this->startedContainer());
        $this->prepareWorkHost();

        $number = $this->journal->runAs(
            'Builder',
            new StartProcessCommand(line: 'ls / /journal-missing', name: 'list two folders', group: ShellCommandGroup::Tool),
        )->get()->output;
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
        $this->prepareWorkHost();
        $number = $this->journal->runAs(
            'Builder',
            new StartProcessCommand(line: 'sleep 300', name: 'wait five minutes', group: ShellCommandGroup::Tool),
        )->get()->output;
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
        $this->prepareWorkHost();
        $number = $this->journal->runAs(
            'Builder',
            new StartProcessCommand(line: 'sleep 3', name: 'wait three seconds', group: ShellCommandGroup::Tool),
        )->get()->output;
        $this->app->make(DockerApi::class)->removeContainer($turnContainer);
        $this->containerId = null;

        $run = $this->journal->superviseOutput($number)->runOfOutput($number);
        $piece = $run->segments()->sole();
        $work = $this->app->make(DockerApi::class)->findContainer("journal-work-{$run->initiating_session_id}");

        $this->assertSame([LifecycleStatus::Ended, 0], [$run->lifecycle, $piece->end_code]);
        $this->assertSame($work?->id, $run->container_id);
        $this->assertNotSame($turnContainer, $run->container_id);
        $temporary = new Mount("journal-tmp-{$run->initiating_session_id}", '/tmp', false);
        $this->assertTrue(array_any($work->mounts, $temporary->isReportedAs(...)));

        Queue::fake([StopDepartingSession::class, ResumeRoutine::class]);
        $this->journal->asOwner(new StopAgentCommand($this->journal->sessionOf('Builder')->agent_id));
        $this->journal->asSystem(new EndAgentSessionCommand($run->watchingSessionId()));
        $this->app->make(RoutineRunner::class)->resume($this->workRun);

        $this->assertNull(
            $this->app->make(DockerApi::class)->findContainer("journal-work-{$run->initiating_session_id}"),
        );
    }

    private function prepareWorkHost(): void
    {
        $session = $this->journal->sessionOf('Builder');
        $input = SessionInput::from(['sessionId' => $session->id]);
        $this->app->make(SessionWorkHost::class)->request($input);
        $job = Queue::pushed(ResumeRoutine::class)->first();
        $this->assertInstanceOf(ResumeRoutine::class, $job);
        $this->workRun = $job->runId;
        $this->app->make(RoutineRunner::class)->resume($job->runId);
    }

    private function startedContainer(): string
    {
        $docker = $this->app->make(DockerApi::class);
        $image = $this->app->make(AgentImageService::class)->prepare($this->app->make(TestDriver::class));
        $docker->buildImage($image);
        $start = new ContainerStart(
            $image->name(),
            'journal-watched-test-'.Str::lower(Str::random(8)),
            ['/usr/bin/sleep', '300'],
        );
        $this->containerId = $docker->createContainer($start);
        $docker->startContainer($this->containerId);

        return $this->containerId;
    }
}
