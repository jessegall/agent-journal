<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\DockerProcessLauncher;
use App\Engine\Drivers\AgentContainer;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Options\Some;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessStartOptions;
use App\Engine\Shell\UnreportedProcessFinisher;
use Illuminate\Support\Facades\File;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(DockerProcessLauncher::class)]
final class DockerProcessLauncherTest extends AgentContainerTestCase
{
    private const string PROCESS = '01JPROCESSAAAAAAAAAAAAAAAA';

    private const string COMMAND = 'cd web && npm test';

    private const string PRINTED = "one\ntwo\n";

    public function test_a_process_runs_in_the_agents_container_with_the_token_made_for_it(): void
    {
        $actorId = $this->workingAgent();

        $this->launcher()->start(new ProcessStartOptions(self::PROCESS, $actorId, 'run-1', self::COMMAND, 'process-token'));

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

    public function test_a_process_started_again_runs_in_its_own_folder(): void
    {
        $actorId = $this->workingAgent();
        $start = new ProcessStartOptions(
            self::PROCESS,
            $actorId,
            'run-1',
            self::COMMAND,
            'process-token',
            workingFolder: new Some('/projects/web'),
        );

        $this->launcher()->start($start);

        $this->assertSame('/projects/web', $this->lastExec()->workingFolder->getOrElse(null));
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

        $this->assertFalse($this->launcher()->stop($actorId, self::PROCESS));

        $this->assertSame([
            '/usr/local/bin/journal-process-stop',
            self::PROCESS,
            '/run/journal-driver/processes',
        ], $this->lastExec()->command);

        $this->assertTrue($this->launcher()->stop($this->newActor()->actorId(), self::PROCESS));
    }

    public function test_a_process_that_left_its_code_or_whose_container_is_gone_is_finished_without_a_report(): void
    {
        $this->workingAgent();

        $ended = $this->startProcess();
        $running = $this->startProcess();
        $folder = new AgentContainer($ended->actorId)->processesFolderIn(config('journal.accounts.driver_stdio_root'));

        File::ensureDirectoryExists($folder);
        File::put("{$folder}/{$ended->id}.code", "3\n");

        $this->travel(1)->minutes();
        $this->app->make(UnreportedProcessFinisher::class)();

        $this->assertSame(3, Process::query()->findOrFail($ended->id)->exit_code->get());
        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($running->id)->status);
        $this->assertSame(137, $this->launcher()->unreportedEndOf($this->newActor()->actorId(), self::PROCESS)->get());
    }

    public function test_the_output_is_what_the_process_printed_so_far_without_the_codes_of_its_colours(): void
    {
        $this->workingAgent();

        $process = $this->startProcess();

        $before = $this->launcher()->outputOf($process->actorId, $process->id);

        $this->writeOutput($process, "\e[37;41mone\e[0m\ntwo\n");

        $this->assertTrue($before->isEmpty());
        $this->assertSame(self::PRINTED, $this->launcher()->outputOf($process->actorId, $process->id)->get());
    }

    public function test_the_processor_time_counts_only_while_the_program_beside_the_process_keeps_it(): void
    {
        $this->workingAgent();

        $process = $this->startProcess();
        $root = config()->string('journal.accounts.driver_stdio_root');
        $folder = new AgentContainer($process->actorId)->processesFolderIn($root);

        $before = $this->launcher()->usedSecondsOf($process->actorId, $process->id);

        File::ensureDirectoryExists($folder);
        File::put("{$folder}/{$process->id}.used", "1234\n");

        $this->assertTrue($before->isEmpty());
        $this->assertSame(12.34, $this->launcher()->usedSecondsOf($process->actorId, $process->id)->get());

        $this->travel(3)->minutes();
        $this->assertTrue($this->launcher()->usedSecondsOf($process->actorId, $process->id)->isEmpty());
    }

    public function test_a_link_an_agent_put_in_place_of_its_output_gives_nothing(): void
    {
        $this->workingAgent();

        $process = $this->startProcess();
        $root = config()->string('journal.accounts.driver_stdio_root');

        File::put("{$root}/login.json", 'a login');

        symlink("{$root}/login.json", new AgentContainer($process->actorId)->processesFolderIn($root)."/{$process->id}.log");

        $this->assertTrue($this->launcher()->outputOf($process->actorId, $process->id)->isEmpty());
    }

    private function launcher(): DockerProcessLauncher
    {
        return $this->app->make(DockerProcessLauncher::class);
    }
}
