<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\DockerProgramLauncher;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dtos\Mount;
use App\Engine\Drivers\ProgramStartOptions;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use PhpOption\None;

#[Tests(DockerProgramLauncher::class)]
final class DockerProgramLauncherTest extends EngineTestCase
{
    public function test_the_program_runs_in_its_provider_s_agent_container(): void
    {
        $docker = new SeenDocker();
        $root = storage_path('framework/testing/driver-stdio');
        $this->app->instance(DockerService::class, $docker);
        config(['journal.accounts.driver_stdio_root' => $root]);

        $start = new ProgramStartOptions('claude', ['--print', '--model', 'haiku'], '/projects/scratch', None::create());
        $this->app->make(DockerProgramLauncher::class)->start($start);

        $this->assertSame('journal-agent-claude', $docker->builtImages[0]->name());
        $this->assertStringContainsString('@anthropic-ai/claude-code', (string) file_get_contents($docker->builtImages[0]->dockerfile()));
        $container = $docker->startedContainers[0];
        $this->assertSame(['socat', '-t', '3600', 'UNIX-LISTEN:/run/journal-driver/stdio.sock,unlink-early,mode=0666', 'EXEC:/usr/local/bin/journal-provider'], $container->command);
        $this->assertSame('/projects/scratch', $container->workingFolder);
        $this->assertSame(Mount::DRIVER_STDIO_FOLDER, $container->mounts[0]->target);
        $argv = json_decode((string) file_get_contents($container->mounts[0]->source.'/argv.json'), true);
        $this->assertSame(['claude', '--print', '--model', 'haiku'], $argv);
    }

    public function test_a_terminal_program_runs_in_a_pseudo_terminal_of_a_separate_session(): void
    {
        $docker = new SeenDocker();
        $this->app->instance(DockerService::class, $docker);
        config(['journal.accounts.driver_stdio_root' => storage_path('framework/testing/driver-stdio')]);
        $start = new ProgramStartOptions('claude', ['--model', 'haiku', 'Hello'], '/projects/scratch', None::create());

        $this->app->make(DockerProgramLauncher::class)->startTerminal($start);

        $command = $docker->startedContainers[0]->command;
        $this->assertSame('EXEC:/usr/local/bin/journal-provider,pty,setsid,ctty,stderr', end($command));
    }
}
