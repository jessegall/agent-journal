<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\DockerProcessLauncher;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Shell\ProcessStartOptions;
use App\Engine\Testing\Attributes\Tests;

#[Tests(DockerProcessLauncher::class)]
final class DockerProcessLauncherTest extends AgentContainerTestCase
{
    private const string PROCESS = '01JPROCESSAAAAAAAAAAAAAAAA';

    private const string COMMAND = 'cd web && npm test';

    private const string PRINTED = "one\ntwo\n";

    public function test_a_process_runs_in_the_agents_container_with_the_token_made_for_it(): void
    {
        $actorId = $this->workingAgent();

        $this->launcher()->start(new ProcessStartOptions(self::PROCESS, $actorId, self::COMMAND, 'process-token'));

        $this->assertSame([
            'setsid',
            '--wait',
            '/usr/local/bin/journal-process',
            self::PROCESS,
            '/run/journal-driver/processes',
            self::COMMAND,
        ], $this->lastExec()->command);

        $this->assertSame([DriverStartOptions::TOKEN_VARIABLE.'=process-token'], $this->lastExec()->environment->entries());
        $this->assertTrue($this->lastExec()->workingFolder->isEmpty());
    }

    public function test_a_process_can_start_only_while_the_agent_has_a_container(): void
    {
        $actorId = $this->workingAgent();

        $this->assertTrue($this->launcher()->refusalFor($actorId)->isEmpty());
        $this->assertTrue($this->launcher()->refusalFor($this->newActor()->actorId())->isDefined());
    }

    public function test_a_stop_ends_the_process_in_the_agents_container(): void
    {
        $actorId = $this->workingAgent();

        $this->launcher()->stop($actorId, self::PROCESS);

        $this->assertSame([
            '/usr/local/bin/journal-process-stop',
            self::PROCESS,
            '/run/journal-driver/processes',
        ], $this->lastExec()->command);
    }

    public function test_the_output_is_what_the_process_printed_so_far(): void
    {
        $this->workingAgent();

        $process = $this->startProcess();

        $before = $this->launcher()->outputOf($process->actorId, $process->id);

        $this->writeOutput($process, self::PRINTED);

        $this->assertTrue($before->isEmpty());
        $this->assertSame(self::PRINTED, $this->launcher()->outputOf($process->actorId, $process->id)->get());
    }

    private function launcher(): DockerProcessLauncher
    {
        return $this->app->make(DockerProcessLauncher::class);
    }
}
