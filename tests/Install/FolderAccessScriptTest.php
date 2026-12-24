<?php

declare(strict_types=1);

namespace Tests\Install;

use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\ScriptTest;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;
use Tests\Support\ShellRun;

/**
 * The folder access script against the Docker mock: it gives the agents' Docker one folder, takes it away again, and never
 * restarts that Docker while an agent runs.
 */
#[ScriptTest('scripts/folder-access.sh')]
final class FolderAccessScriptTest extends EngineTestCase
{
    private const string SAMPLE_NO_HOST_PATH = 'create_host_path: false';

    private const string SAMPLE_NO_VOLUMES = 'volumes: []';

    private const string SAMPLE_FILE_SHARING = 'File sharing';

    private const string GRANT = '01jgr4ntaaaaaaaaaaaaaaaaaa';

    /**
     * The grant of a folder whose request is dropped or left over.
     */
    private const string CANCELLED_GRANT = '01jgr4ntbbbbbbbbbbbbbbbbbb';

    /**
     * The call that lists the agents' containers.
     */
    private const string AGENTS = 'compose exec -T agent-docker docker ps -q';

    private const string RESTART = 'compose up -d --no-deps --wait agent-docker';

    private RecordedDocker|null $docker = null;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->docker?->stop();

        parent::tearDown();
    }

    public function test_a_given_folder_shows_in_the_agents_docker_and_is_written_down(): void
    {
        $project = $this->installation(['folder-access']);

        $run = $this->request('give '.self::GRANT.' '.$project);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertContains(self::RESTART, $this->docker()->calls());
        $this->assertStringContainsString("\"{$project}\"", $this->file('project-exports/compose.folders.yaml'));

        $this->assertStringContainsString(
            self::SAMPLE_NO_HOST_PATH,
            $this->file('project-exports/compose.folders.yaml'),
        );

        $settings = explode("\n", trim($this->file('.env')));

        $this->assertSame([
            'COMPOSE_PROJECT_NAME=journal-journal',
            'COMPOSE_FILE=compose.yaml:project-exports/compose.folders.yaml',
        ], $settings);

        $this->assertStringStartsWith(self::GRANT.' ', $this->file('project-exports/bound.list'));
        $this->assertSame([], $this->requests());
    }

    public function test_a_taken_folder_leaves_the_agents_docker(): void
    {
        $project = $this->installation(['folder-access']);

        $this->request('give '.self::GRANT.' '.$project);

        $run = $this->request('take '.self::GRANT);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringContainsString(self::SAMPLE_NO_VOLUMES, $this->file('project-exports/compose.folders.yaml'));
        $this->assertSame('', $this->file('project-exports/bound.list'));
    }

    #[TestWith(['folder-access-busy'], 'while one runs')]
    #[TestWith(['folder-access-unknown'], 'while Docker cannot say')]
    public function test_nothing_restarts_while_an_agent_may_run(string $recording): void
    {
        $project = $this->installation([$recording, 'folder-access']);

        $run = $this->request('give '.self::GRANT.' '.$project, [
            'JOURNAL_FOLDER_WAIT_TRIES' => '1',
            'JOURNAL_FOLDER_WAIT_SECONDS' => '0',
        ]);

        $this->assertSame(3, $run->exitCode);
        $this->assertNotContains(self::RESTART, $this->docker()->calls());
        $this->assertSame(['request.'.self::GRANT], $this->requests());
        $this->assertSame("waiting\n", $this->file('project-exports/status'));
    }

    public function test_a_request_cancelled_during_the_wait_is_not_given_and_one_made_then_is(): void
    {
        $project = $this->installation(['folder-access']);

        $this->docker()->respondOnceFrom(dirname(__DIR__).'/Recordings/Docker/folder-access-busy.json', self::AGENTS);

        $folder = $this->folder().'/project-exports';

        // The script sleeps once, for the agent that runs; the user cancels one folder and asks for another meanwhile.
        $this->docker()->addExecutable('sleep', implode("\n", [
            '#!/bin/sh',
            "rm {$folder}/request.".self::CANCELLED_GRANT,
            "echo 'give ".self::GRANT." {$project}' > {$folder}/request.".self::GRANT,
        ])."\n");

        $run = $this->request('give '.self::CANCELLED_GRANT.' '.dirname($project));

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringStartsWith(self::GRANT.' ', $this->file('project-exports/bound.list'));
        $this->assertStringNotContainsString(self::CANCELLED_GRANT, $this->file('project-exports/bound.list'));
    }

    public function test_a_request_a_stopped_run_left_is_settled_by_the_next(): void
    {
        $project = $this->installation(['folder-access']);
        $claimed = $this->folder().'/project-exports/claimed.'.self::CANCELLED_GRANT;

        file_put_contents($claimed, 'take '.self::CANCELLED_GRANT."\n");

        $this->assertTrue($this->request('give '.self::GRANT.' '.$project)->hasSucceeded());

        $this->assertSame([], $this->requests());
    }

    public function test_a_folder_docker_desktop_refuses_keeps_the_folders_it_had_and_says_why(): void
    {
        $project = $this->installation(['folder-access-refused', 'folder-access']);

        $run = $this->request('give '.self::GRANT.' '.$project);

        $this->assertSame(1, $run->exitCode);
        $this->assertStringContainsString(self::SAMPLE_FILE_SHARING, $this->file('project-exports/refusal.txt'));
        $this->assertStringContainsString(self::SAMPLE_NO_VOLUMES, $this->file('project-exports/compose.folders.yaml'));
    }

    public function test_the_home_folder_and_the_installation_are_never_given(): void
    {
        $this->installation(['folder-access']);

        $run = $this->request('give '.self::GRANT.' '.$this->docker()->home);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringContainsString(self::GRANT, $this->file('project-exports/refusal.txt'));
        $this->assertNotContains(self::RESTART, $this->docker()->calls());
    }

    public function test_a_hidden_folder_of_the_home_folder_is_never_given_and_each_folder_asked_for_is_named(): void
    {
        $this->installation(['folder-access']);

        $hidden = $this->docker()->home.'/.ssh';

        mkdir($hidden, recursive: true);

        $run = $this->request('give '.self::GRANT." {$hidden}");

        $this->assertStringContainsString($hidden, $run->output);
        $this->assertStringContainsString(self::GRANT, $this->file('project-exports/refusal.txt'));
        $this->assertNotContains(self::RESTART, $this->docker()->calls());
    }

    public function test_a_folder_inside_or_around_one_the_agents_have_is_not_given(): void
    {
        $project = $this->installation(['folder-access']);

        mkdir("{$project}/packages/site", 0777, true);

        $this->request('give '.self::GRANT.' '.$project);

        foreach (["{$project}/packages/site", dirname($project)] as $overlapping) {
            $run = $this->request('give '.self::CANCELLED_GRANT.' '.$overlapping);

            $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
            $this->assertStringStartsWith(self::CANCELLED_GRANT.' ', $this->file('project-exports/refusal.txt'));
            $this->assertStringStartsWith(self::GRANT.' ', $this->file('project-exports/bound.list'));
            $this->assertStringNotContainsString(self::CANCELLED_GRANT, $this->file('project-exports/bound.list'));
        }
    }

    public function test_a_folder_around_the_shared_projects_folder_is_not_given(): void
    {
        $project = $this->installation(['folder-access']);

        mkdir("{$project}/projects");

        file_put_contents($this->folder().'/.env', "JOURNAL_PROJECTS_FOLDER={$project}/projects\n", FILE_APPEND);

        $this->request('give '.self::GRANT.' '.$project);

        $this->assertStringStartsWith(self::GRANT.' ', $this->file('project-exports/refusal.txt'));
    }

    public function test_one_folder_is_given_to_two_projects(): void
    {
        $project = $this->installation(['folder-access']);

        $this->request('give '.self::GRANT.' '.$project);
        $this->request('give '.self::CANCELLED_GRANT.' '.$project);

        $this->assertStringContainsString('/'.self::GRANT, $this->file('project-exports/compose.folders.yaml'));
        $this->assertStringContainsString('/'.self::CANCELLED_GRANT, $this->file('project-exports/compose.folders.yaml'));
    }

    public function test_a_run_that_stopped_after_writing_the_compose_file_is_finished_by_the_next(): void
    {
        $project = $this->installation(['folder-access']);

        file_put_contents(
            $this->folder().'/project-exports/compose.folders.yaml',
            "services:\n    agent-docker:\n        volumes: []\n",
        );

        $run = $this->request('give '.self::GRANT.' '.$project);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringContainsString($project, $this->file('project-exports/compose.folders.yaml'));
        $this->assertStringStartsWith(self::GRANT.' ', $this->file('project-exports/bound.list'));
    }

    /**
     * An installation with the folder access script, its libraries and a project folder of its owner; the folder's path.
     *
     * @param  list<string>  $recordings
     * @return string
     */
    private function installation(array $recordings): string
    {
        $paths = array_map(
            static fn (string $name): string => dirname(__DIR__)."/Recordings/Docker/{$name}.json",
            $recordings,
        );

        $this->docker = RecordedDocker::fromFiles($paths);

        $root = dirname(__DIR__, 2);
        $project = $this->docker->home.'/work/atlas';

        mkdir($this->folder().'/scripts/lib', 0777, true);
        mkdir($this->folder().'/project-exports', 0777, true);
        mkdir($project, 0777, true);

        copy($root.'/scripts/folder-access.sh', $this->folder().'/scripts/folder-access.sh');
        copy($root.'/scripts/lib/settings.sh', $this->folder().'/scripts/lib/settings.sh');
        copy($root.'/scripts/lib/folder-access.sh', $this->folder().'/scripts/lib/folder-access.sh');

        mkdir($this->folder().'/resources/terminal/lib', 0777, true);

        copy($root.'/resources/terminal/lib/texts.sh', $this->folder().'/resources/terminal/lib/texts.sh');
        copy($root.'/resources/terminal/texts.tsv', $this->folder().'/resources/terminal/texts.tsv');

        file_put_contents($this->folder().'/.env', "COMPOSE_PROJECT_NAME=journal-journal\nCOMPOSE_FILE=compose.yaml\n");

        return $project;
    }

    /**
     * Writes the request as the journal does, in a file named after its grant.
     */
    private function writeRequest(string $request): void
    {
        $grant = explode(' ', $request)[1];

        file_put_contents($this->folder()."/project-exports/request.{$grant}", $request."\n");
    }

    /**
     * The requests that wait or were not finished, by the name of their file.
     *
     * @return list<string>
     */
    private function requests(): array
    {
        $files = glob($this->folder().'/project-exports/{request,claimed}.*', GLOB_BRACE);

        return array_map(basename(...), $files);
    }

    /**
     * Writes the request and runs the script in the installation.
     *
     * @param  string  $request
     * @param  array<string, string>  $environment
     * @return ShellRun
     */
    private function request(string $request, array $environment = []): ShellRun
    {
        $this->writeRequest($request);

        return $this->docker()->run($this->folder().'/scripts/folder-access.sh', [
            'HOME' => $this->docker()->home,
            'JOURNAL_SYSTEM_FOLDERS' => '/etc /usr',
            ...$environment,
        ]);
    }

    /**
     * What a file of the installation holds; nothing when it is not there.
     */
    private function file(string $path): string
    {
        $file = $this->folder().'/'.$path;

        if (is_file($file)) {
            return (string) file_get_contents($file);
        }

        return '';
    }

    /**
     * @return string
     */
    private function folder(): string
    {
        return $this->docker()->home.'/journal';
    }

    /**
     * @return RecordedDocker
     */
    private function docker(): RecordedDocker
    {
        return $this->docker ?? throw new \LogicException('The installation is not made.');
    }
}
