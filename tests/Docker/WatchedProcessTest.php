<?php

declare(strict_types=1);

namespace Tests\Docker;

use App\Docker\Contracts\DockerService as Docker;
use App\Docker\Values\ContainerStart;
use App\Drivers\AgentImageService;
use App\Processes\Commands\StartProcess\StartProcessCommand;
use App\Processes\Enums\LifecycleStatus;
use App\Processes\Enums\OutputStream;
use App\Processes\StoredOutput;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Docker\Fixtures\TestDriver;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\TestCase;

/**
 * A command an agent starts with start_process runs as one exec in the agent's container, in the shipped image: its
 * supervisor names the command's process group, keeps the handshake out of the output, stores its standard output
 * and error apart, and records the exit code Docker reports as the run's end.
 */
#[TimeLimit(seconds: 600, reason: 'A first run builds the test driver image; later runs reuse its cache.')]
final class WatchedProcessTest extends TestCase
{
    use RefreshHookDatabase;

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

        $number = $this->journal->runAs('Builder', new StartProcessCommand('ls / /journal-missing'));
        $run = $this->journal->superviseOutput($number)->runOfOutput($number);
        $part = $run->parts()->sole();
        $stored = $this->app->make(StoredOutput::class);

        $this->assertSame([LifecycleStatus::Ended, 2], [$run->lifecycle, $part->end_code]);
        $this->assertGreaterThan(1, $run->process_group_id);
        // ls names each folder it lists first, so the output starting with the first folder shows the handshake is gone.
        $this->assertStringStartsWith('/:', $stored->bytes($part, OutputStream::Stdout));
        $this->assertStringContainsString('journal-missing', $stored->bytes($part, OutputStream::Stderr));
    }

    private function startedContainer(): string
    {
        $docker = $this->app->make(Docker::class);
        $image = $this->app->make(AgentImageService::class)->prepare(new TestDriver());
        $docker->buildImage($image);
        $this->containerId = $docker->startContainer(new ContainerStart(
            $image->name(),
            'journal-watched-test-'.Str::lower(Str::random(8)),
            ['/usr/bin/sleep', '300'],
        ))->id;

        return $this->containerId;
    }
}
