<?php

declare(strict_types=1);

namespace Tests\Docker;

use App\Docker\Contracts\DockerService as Docker;
use App\Docker\Dtos\ContainerStart;
use App\Drivers\AgentImageService;
use App\Processes\Commands\StartProcess\StartProcessCommand;
use App\Processes\Enums\LifecycleStatus;
use App\Processes\Enums\OutputStream;
use App\Processes\Events\ProcessRunSpawned;
use App\Processes\StoredOutput;
use App\Shell\Enums\ShellCommandGroup;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Docker\Fixtures\TestDriver;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\TestCase;

/**
 * A start_process command runs as one exec in the agent's container: the handshake stays out of its output, standard
 * output and error are kept apart, Docker's exit code ends the run, and a stop ends its group and the run stopped.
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
    }

    protected function tearDown(): void
    {
        if ($this->containerId !== null) {
            $this->app->make(Docker::class)->removeContainer($this->containerId);
        }

        parent::tearDown();
    }

    #[Test]
    public function the_command_runs_in_the_agents_container_and_its_output_and_exit_are_kept(): void
    {
        $this->journal->owner()->agent('Builder')->holdSupervisorStarts();
        $this->journal->sessionOf('Builder')->runIn($this->startedContainer());

        $number = $this->journal->runAs('Builder', new StartProcessCommand('ls / /journal-missing', 'list two folders', ShellCommandGroup::Tool));
        $run = $this->journal->superviseOutput($number)->runOfOutput($number);
        $part = $run->parts()->sole();
        $stored = $this->app->make(StoredOutput::class);

        $this->assertSame([LifecycleStatus::Ended, 2], [$run->lifecycle, $part->end_code]);
        $this->assertGreaterThan(1, $run->process_group_id);
        // ls names each folder it lists first, so the output starting with the first folder shows the handshake is gone.
        $this->assertStringStartsWith('/:', $stored->bytes($part, OutputStream::Stdout));
        $this->assertStringContainsString('journal-missing', $stored->bytes($part, OutputStream::Stderr));
    }

    #[Test]
    public function a_stop_ends_the_running_commands_group_and_the_run_ends_stopped(): void
    {
        $this->journal->owner()->agent('Builder')->holdSupervisorStarts();
        $this->journal->sessionOf('Builder')->runIn($this->startedContainer());
        $number = $this->journal->runAs('Builder', new StartProcessCommand('sleep 300', 'wait five minutes', ShellCommandGroup::Tool));
        $startedAt = microtime(true);

        $run = $this->journal->stopOutputAt($number, ProcessRunSpawned::class, 'owner-stop')
            ->superviseOutput($number)
            ->runOfOutput($number);

        $this->assertSame(LifecycleStatus::Stopped, $run->lifecycle);
        $this->assertLessThan(self::STOP_SECOND_LIMIT, microtime(true) - $startedAt);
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
