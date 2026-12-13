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
    private const string ACTOR = '01JACTORAAAAAAAAAAAAAAAAAA';

    public function test_an_agents_turns_run_in_one_container_of_its_provider_that_outlives_each_turn(): void
    {
        $docker = $this->dockerMock();

        $start = new ProgramStartOptions(self::ACTOR, 'claude', [
            '--print',
            '--model',
            'haiku',
        ], '/projects/scratch', None::create(), ['JOURNAL_TOKEN' => 't1']);

        $launcher = $this->app->make(DockerProgramLauncher::class);

        $launcher->start($start);
        $launcher->start($start);

        $this->assertSame('journal-agent-claude', $docker->builtImages[0]->name());
        $this->assertStringContainsString('@anthropic-ai/claude-code', (string) file_get_contents($docker->builtImages[0]->dockerfile()));
        $this->assertCount(1, $docker->startedContainers);

        $container = $docker->startedContainers[0];

        $this->assertSame('journal-agent-01jactoraaaaaaaaaaaaaaaaaa', $container->name);
        $this->assertSame(['sleep', 'infinity'], $container->command);
        $this->assertSame('/projects/scratch', $container->workingFolder);
        $this->assertSame(Mount::DRIVER_STDIO_FOLDER, $container->mounts[0]->target);
        $this->assertCount(2, $docker->execs);

        $turn = $docker->execs[1]['start'];

        $this->assertSame(['JOURNAL_TOKEN' => 't1'], $turn->environment);

        $provider = $turn->command[array_key_last($turn->command)];
        $turnPath = substr($provider, strrpos($provider, ' ') + 1, -strlen(',setsid'));

        $this->assertMatchesRegularExpression('#^/run/journal-driver/[0-9a-z]{26}$#', $turnPath);

        $turnFolder = $container->mounts[0]->source.substr($turnPath, strlen(Mount::DRIVER_STDIO_FOLDER));
        $argv = json_decode((string) file_get_contents($turnFolder.'/argv.json'), true);

        $this->assertSame(['claude', '--print', '--model', 'haiku'], $argv);
    }

    public function test_the_folders_a_turn_names_are_mounted_in_the_agent_container(): void
    {
        $docker = $this->dockerMock();
        $chatFiles = new Mount('/srv/journal/uploads/chats/01jinbox', '/uploads/chats/01jinbox', false);

        $this->app->make(DockerProgramLauncher::class)->start(new ProgramStartOptions(self::ACTOR, 'claude', ['--print'], '/projects/scratch', None::create(), mounts: [$chatFiles]));

        $this->assertContains($chatFiles, $docker->startedContainers[0]->mounts);
    }

    public function test_a_turn_in_another_folder_replaces_the_agent_container(): void
    {
        $docker = $this->dockerMock();
        $launcher = $this->app->make(DockerProgramLauncher::class);

        $launcher->start(new ProgramStartOptions(self::ACTOR, 'claude', ['--print'], '/projects/scratch', None::create()));
        $launcher->start(new ProgramStartOptions(self::ACTOR, 'claude', ['--print'], '/projects/site', None::create()));

        $this->assertCount(2, $docker->startedContainers);
        $this->assertSame(['container-1'], $docker->removedContainers);
    }

    public function test_an_agent_container_names_what_its_image_was_built_from_so_a_changed_image_replaces_it(): void
    {
        $docker = $this->dockerMock();

        $this->app->make(DockerProgramLauncher::class)->start(new ProgramStartOptions(self::ACTOR, 'claude', ['--print'], '/projects/scratch', None::create()));

        $builtFrom = basename(dirname($docker->builtImages[0]->dockerfile()));

        $this->assertSame($builtFrom, $docker->startedContainers[0]->labels['journal.image']);
    }

    public function test_stopping_an_agents_container_removes_it(): void
    {
        $docker = $this->dockerMock();
        $launcher = $this->app->make(DockerProgramLauncher::class);

        $launcher->start(new ProgramStartOptions(self::ACTOR, 'claude', ['--print'], '/projects/scratch', None::create()));

        $launcher->stopAgentContainer(self::ACTOR);

        $this->assertSame(['container-1'], $docker->removedContainers);
        $this->assertNull($docker->inspectNamed('journal-agent-01jactoraaaaaaaaaaaaaaaaaa'));
    }

    public function test_a_terminal_program_runs_in_a_pseudo_terminal_of_a_separate_session(): void
    {
        $docker = $this->dockerMock();

        $start = new ProgramStartOptions('01JACTORAAAAAAAAAAAAAAAAAA', 'claude', [
            '--model',
            'haiku',
            'Hello',
        ], '/projects/scratch', None::create());

        $this->app->make(DockerProgramLauncher::class)->startTerminal($start);

        $command = $docker->startedContainers[0]->command;

        $this->assertSame('EXEC:/usr/local/bin/journal-provider,pty,setsid,ctty,stderr', end($command));
    }

    /**
     * A Docker mock the launcher uses, with the stdio folders under the test storage.
     */
    private function dockerMock(): SeenDocker
    {
        $docker = new SeenDocker();

        $this->app->instance(DockerService::class, $docker);

        config(['journal.accounts.driver_stdio_root' => storage_path('framework/testing/driver-stdio')]);

        return $docker;
    }
}
