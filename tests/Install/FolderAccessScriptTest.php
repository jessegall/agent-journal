<?php

declare(strict_types=1);

namespace Tests\Install;

use App\Engine\Options\None;
use Illuminate\Contracts\View\Factory;
use Illuminate\Support\Facades\File;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MockServer;
use Tests\Support\RecordedDocker;
use Tests\Support\ShellRun;

/**
 * The folder access script against the Docker mock: it gives the agents' Docker one folder, takes it away again, and never
 * restarts that Docker while an agent runs.
 */
#[TestSubject('scripts/folder-access.sh')]
final class FolderAccessScriptTest extends EngineTestCase
{
    private const string KEEPS_HOST_PATH = 'create_host_path: false';

    private const string EMPTY_VOLUMES = 'volumes: []';

    private const string FILE_SHARING = 'File sharing';

    private const string GRANT = '01jgr4ntaaaaaaaaaaaaaaaaaa';

    /**
     * The compose file that gives the folders, where the script keeps it.
     */
    private const string COMPOSE_FILE = '.update/folders/compose.folders.yaml';

    /**
     * The folders given, as the journal reads them.
     */
    private const string GIVEN = 'storage/installation/reports/folders/bound.list';

    /**
     * Why folders were refused, as the journal reads it.
     */
    private const string REFUSALS = 'storage/installation/reports/folders/refusal.txt';

    /**
     * The grant of a folder whose request is dropped or left over.
     */
    private const string CANCELLED_GRANT = '01jgr4ntbbbbbbbbbbbbbbbbbb';

    /**
     * The call that lists the agents' containers.
     */
    private const string AGENTS = 'compose exec -T agent-docker docker ps -q';

    private const string RESTART = 'compose up -d --no-deps --wait agent-docker';

    /**
     * The journal command version 4 left on the machine.
     */
    private const string VERSION_FOUR = "#!/bin/sh\n# agent-journal: the journal command. It finds the project by its folder.\n";

    private const string COMMIT = '0123456789abcdef0123456789abcdef01234567';

    private RecordedDocker|null $docker = null;

    private MockServer|null $mockJournal = null;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->mockJournal?->stop();
        $this->docker?->stop();

        parent::tearDown();
    }

    public function test_a_given_folder_shows_in_the_agents_docker_and_is_written_down(): void
    {
        $project = $this->installation(['folder-access']);

        $run = $this->request('give '.self::GRANT.' '.$project);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertContains(self::RESTART, $this->docker()->calls());
        $this->assertStringContainsString("\"{$project}\"", $this->file(self::COMPOSE_FILE));

        $this->assertStringContainsString(
            self::KEEPS_HOST_PATH,
            $this->file(self::COMPOSE_FILE),
        );

        $settings = explode("\n", trim($this->file('.env')));

        $this->assertSame([
            'COMPOSE_PROJECT_NAME=journal-journal',
            'COMPOSE_FILE=compose.yaml:.update/folders/compose.folders.yaml',
        ], $settings);

        $this->assertStringStartsWith(self::GRANT.' ', $this->file(self::GIVEN));
        $this->assertSame([], $this->requests());
    }

    public function test_the_yes_to_a_folder_links_it_beside_the_journal_command_of_version_4(): void
    {
        $project = $this->installation(['folder-access']);
        $home = $this->docker()->home;

        $this->linkableMachine($project);

        file_put_contents("{$home}/bin/journal", self::VERSION_FOUR);

        $run = $this->answer('yes', ['JOURNAL_BIN_FOLDER' => "{$home}/bin"]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertSame("a-key-for-the-test\n", file_get_contents("{$project}/.journal/journal.test/key"));
        $this->assertFileExists("{$project}/.journal/journal");
        $this->assertStringContainsString('Journal project launcher', (string) file_get_contents("{$home}/bin/journal"));
        $this->assertSame(self::VERSION_FOUR, file_get_contents("{$home}/bin/journal-4"));
        $this->assertStringContainsString("cd '{$project}' && journal claude", $run->output);
    }

    public function test_a_machine_without_the_command_on_its_path_is_told_the_folders_own_command(): void
    {
        $project = $this->installation(['folder-access']);
        $home = $this->docker()->home;

        $this->linkableMachine($project);

        $run = $this->answer('yes', ['JOURNAL_BIN_FOLDER' => "{$home}/elsewhere"]);

        $this->assertStringContainsString("cd '{$project}' && sh .journal/journal claude", $run->output);
    }

    public function test_a_folder_that_could_not_be_linked_is_given_and_says_so(): void
    {
        $project = $this->installation(['folder-access']);

        $this->docker()->respond($this->printerCall(), exit: 1);
        $this->writeRequest('give '.self::GRANT.' '.$project);

        $run = $this->answer('yes');

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringContainsString($project, $run->errorOutput);
        $this->assertFileDoesNotExist("{$project}/.journal/journal");
        $this->assertStringStartsWith(self::GRANT.' ', $this->file(self::GIVEN));
    }

    #[TestWith(['no', ''], 'a folder the owner says no to')]
    #[TestWith(['yes', "JOURNAL_ON_SERVER=yes\n"], 'a folder of a server')]
    public function test_no_link_script_is_asked_for(string $answer, string $setting): void
    {
        $project = $this->installation(['folder-access']);

        file_put_contents($this->folder().'/.env', $setting, FILE_APPEND);

        $this->writeRequest('give '.self::GRANT.' '.$project);

        $run = $this->answer($answer);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertNotContains(implode(' ', $this->printerCall()), $this->docker()->calls());
    }

    public function test_a_taken_folder_leaves_the_agents_docker(): void
    {
        $project = $this->installation(['folder-access']);

        $this->request('give '.self::GRANT.' '.$project);

        $run = $this->request('take '.self::GRANT);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringContainsString(self::EMPTY_VOLUMES, $this->file(self::COMPOSE_FILE));
        $this->assertSame('', $this->file(self::GIVEN));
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
        $this->assertSame(['claimed.'.self::GRANT], $this->requests());
        $this->assertSame("waiting\n", $this->file('storage/installation/reports/folders/status'));
    }

    public function test_a_request_cancelled_during_the_wait_is_not_given_and_one_made_then_is(): void
    {
        $project = $this->installation(['folder-access']);

        $this->docker()->respondOnceFrom(dirname(__DIR__).'/Recordings/Docker/folder-access-busy.json', self::AGENTS);

        $folder = $this->folder().'/project-exports';

        // The script sleeps once, for the agent that runs; the journal takes one folder back and asks for another meanwhile.
        $this->docker()->addExecutable('sleep', implode("\n", [
            '#!/bin/sh',
            "echo 'take ".self::CANCELLED_GRANT."' > {$folder}/request.".self::CANCELLED_GRANT,
            "echo 'give ".self::GRANT." {$project}' > {$folder}/request.".self::GRANT,
        ])."\n");

        $run = $this->request('give '.self::CANCELLED_GRANT.' '.dirname($project));

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringStartsWith(self::GRANT.' ', $this->file(self::GIVEN));
        $this->assertStringNotContainsString(self::CANCELLED_GRANT, $this->file(self::GIVEN));
    }

    public function test_a_request_a_stopped_run_left_is_settled_by_the_next(): void
    {
        $project = $this->installation(['folder-access']);
        $claimed = $this->folder().'/.update/folders/claimed/'.self::CANCELLED_GRANT;

        mkdir(dirname($claimed), 0777, true);
        file_put_contents($claimed, 'take '.self::CANCELLED_GRANT."\n");

        $this->assertTrue($this->request('give '.self::GRANT.' '.$project)->hasSucceeded());

        $this->assertSame([], $this->requests());
    }

    public function test_a_folder_docker_desktop_refuses_keeps_the_folders_it_had_and_says_why(): void
    {
        $project = $this->installation(['folder-access-refused', 'folder-access']);

        $run = $this->request('give '.self::GRANT.' '.$project);

        $this->assertSame(1, $run->exitCode);
        $this->assertStringContainsString(self::FILE_SHARING, $this->file(self::REFUSALS));
        $this->assertStringContainsString(self::EMPTY_VOLUMES, $this->file(self::COMPOSE_FILE));
    }

    public function test_the_home_folder_and_the_installation_are_never_given(): void
    {
        $this->installation(['folder-access']);

        $run = $this->request('give '.self::GRANT.' '.$this->docker()->home);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringContainsString(self::GRANT, $this->file(self::REFUSALS));
        $this->assertNotContains(self::RESTART, $this->docker()->calls());
    }

    public function test_a_hidden_folder_of_the_home_folder_is_never_given_and_each_folder_asked_for_is_named(): void
    {
        $this->installation(['folder-access']);

        $hidden = $this->docker()->home.'/.ssh';

        mkdir($hidden, recursive: true);

        $run = $this->request('give '.self::GRANT." {$hidden}");

        $this->assertStringContainsString($hidden, $run->output);
        $this->assertStringContainsString(self::GRANT, $this->file(self::REFUSALS));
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
            $this->assertStringStartsWith(self::CANCELLED_GRANT.' ', $this->file(self::REFUSALS));
            $this->assertStringStartsWith(self::GRANT.' ', $this->file(self::GIVEN));
            $this->assertStringNotContainsString(self::CANCELLED_GRANT, $this->file(self::GIVEN));
        }
    }

    public function test_a_folder_around_the_shared_projects_folder_is_not_given(): void
    {
        $project = $this->installation(['folder-access']);

        mkdir("{$project}/projects");

        file_put_contents($this->folder().'/.env', "JOURNAL_PROJECTS_FOLDER={$project}/projects\n", FILE_APPEND);

        $this->request('give '.self::GRANT.' '.$project);

        $this->assertStringStartsWith(self::GRANT.' ', $this->file(self::REFUSALS));
    }

    public function test_one_folder_is_given_to_two_projects(): void
    {
        $project = $this->installation(['folder-access']);

        $this->request('give '.self::GRANT.' '.$project);
        $this->request('give '.self::CANCELLED_GRANT.' '.$project);

        $this->assertStringContainsString('/'.self::GRANT, $this->file(self::COMPOSE_FILE));
        $this->assertStringContainsString('/'.self::CANCELLED_GRANT, $this->file(self::COMPOSE_FILE));
    }

    public function test_a_run_that_stopped_after_writing_the_compose_file_is_finished_by_the_next(): void
    {
        $project = $this->installation(['folder-access']);

        mkdir(dirname($this->folder().'/'.self::COMPOSE_FILE), 0777, true);
        file_put_contents(
            $this->folder().'/'.self::COMPOSE_FILE,
            "services:\n    agent-docker:\n        volumes: []\n",
        );

        $run = $this->request('give '.self::GRANT.' '.$project);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringContainsString($project, $this->file(self::COMPOSE_FILE));
        $this->assertStringStartsWith(self::GRANT.' ', $this->file(self::GIVEN));
    }

    public function test_the_folders_of_an_earlier_release_wait_until_the_owner_says_yes_again(): void
    {
        $project = $this->installation(['folder-access']);
        $exports = $this->folder().'/project-exports';

        file_put_contents("{$exports}/compose.folders.yaml", "services:\n    agent-docker:\n        privileged: true\n");
        file_put_contents("{$exports}/bound.list", self::GRANT." 1:2 {$project}\n");
        file_put_contents(
            $this->folder().'/.env',
            "COMPOSE_PROJECT_NAME=journal-journal\nCOMPOSE_FILE=compose.yaml:project-exports/compose.folders.yaml\n",
        );

        $unasked = $this->runScript();

        $this->assertTrue($unasked->hasSucceeded(), $unasked->errorOutput);
        $this->assertSame([], $this->docker()->calls());
        $this->assertStringNotContainsString('project-exports/compose', $this->file('.env'));
        $this->assertSame(self::GRANT."\n", $this->file('storage/installation/reports/folders/unconfirmed'));

        $answered = $this->runScript('yes');

        $this->assertTrue($answered->hasSucceeded(), $answered->errorOutput);
        $this->assertStringContainsString($project, $answered->output);
        $this->assertStringStartsWith(self::GRANT.' ', $this->file(self::GIVEN));
        $this->assertSame('', $this->file('storage/installation/reports/folders/unconfirmed'));
        $this->assertStringNotContainsString('privileged', $this->file(self::COMPOSE_FILE));
        $this->assertStringNotContainsString('project-exports/compose', $this->file('.env'));
    }

    public function test_a_folder_of_an_earlier_release_the_owner_says_no_to_is_not_given(): void
    {
        $project = $this->installation(['folder-access']);

        file_put_contents($this->folder().'/project-exports/bound.list', self::GRANT." 1:2 {$project}\n");

        $run = $this->runScript('no');

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringStartsWith(self::GRANT.' ', $this->file(self::REFUSALS));
        $this->assertSame('', $this->file(self::GIVEN));
    }

    public function test_a_compose_file_in_the_shared_folder_is_never_among_those_compose_reads(): void
    {
        $project = $this->installation(['folder-access']);

        file_put_contents($this->folder().'/project-exports/compose.folders.yaml', "services: {}\n");

        $this->request('give '.self::GRANT.' '.$project);

        $this->assertStringContainsString('COMPOSE_FILE=compose.yaml:.update/folders/compose.folders.yaml', $this->file('.env'));
        $this->assertStringNotContainsString('project-exports/compose', $this->file('.env'));
    }

    public function test_a_request_that_is_a_link_is_dropped_and_what_it_names_stays(): void
    {
        $project = $this->installation(['folder-access']);
        $outside = $this->docker()->home.'/outside';

        file_put_contents($outside, 'give '.self::GRANT." {$project}\n");
        symlink($outside, $this->folder().'/project-exports/request.'.self::GRANT);

        $run = $this->runScript();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertSame([], $this->docker()->calls());
        $this->assertSame([], $this->requests());
        $this->assertFileExists($outside);
    }

    public function test_the_folder_given_is_the_very_text_asked_for_also_with_a_dollar_sign(): void
    {
        $project = $this->installation(['folder-access']).'/$HOME';

        mkdir($project, 0777, true);

        $this->request('give '.self::GRANT.' '.$project);

        $this->assertStringContainsString(str_replace('$', '$$', $project), $this->file(self::COMPOSE_FILE));
    }

    /**
     * Runs the script in the installation, answering its questions with the given word when one is given.
     */
    private function runScript(string $answer = ''): ShellRun
    {
        return $this->answer($answer);
    }

    /**
     * Runs the script in the installation with the given environment, answering its questions when an answer is given.
     *
     * @param  string  $answer
     * @param  array<string, string>  $environment
     * @return ShellRun
     */
    private function answer(string $answer, array $environment = []): ShellRun
    {
        $script = $this->docker()->home.'/run.sh';
        $run = 'exec sh '.$this->folder().'/scripts/folder-access.sh';

        file_put_contents($script, $answer === '' ? $run : "printf '%s\\n' {$answer} | {$run}");

        return $this->docker()->run($script, [
            'HOME' => $this->docker()->home,
            'JOURNAL_SYSTEM_FOLDERS' => '/etc /usr',
            ...$answer === '' ? [] : ['JOURNAL_FOLDER_ANSWERS_AS_INPUT' => 'yes'],
            ...$environment,
        ]);
    }

    /**
     * The call that asks the journal for the link script of the given folder.
     *
     * @return list<string>
     */
    private function printerCall(): array
    {
        return ['compose', 'exec', '-T', 'app', 'php', 'artisan', 'journal:folder-link-script', self::GRANT];
    }

    /**
     * Asks for the folder on a machine that has a journal client, against a journal that takes the link script's report,
     * with the script the journal prints for it.
     */
    private function linkableMachine(string $project): void
    {
        $home = $this->docker()->home;
        $client = "{$home}/.local/share/journal";

        mkdir("{$client}/".self::COMMIT, 0777, true);
        file_put_contents("{$client}/".self::COMMIT.'/launcher.sh', "#!/bin/sh\n");
        file_put_contents("{$client}/current", self::COMMIT."\n");

        $router = base_path('tests/Fixtures/Projects/link-journal.php');
        $this->mockJournal = MockServer::start($router, ['REPORT_FILE' => "{$home}/report.json"]);

        $this->docker()->respond($this->printerCall(), $this->linkScriptFor($project));
        $this->writeRequest('give '.self::GRANT.' '.$project);
    }

    /**
     * The link script the journal gives for a project in the folder, which reports to the mock journal.
     */
    private function linkScriptFor(string $project): string
    {
        $view = base_path('domain/Projects/resources/views/project-link-script.blade.php');

        return $this->app->make(Factory::class)->file($view, [
            'linkAddress' => $this->mockJournal?->address().'/link',
            'journalAddress' => 'http://journal.test',
            'code' => str_repeat('a', 64),
            'serverNames' => ['journal.test'],
            'installation' => '01hzzzzzzzzzzzzzzzzzzzzzz1',
            'journalCommand' => File::get(base_path('domain/Projects/resources/terminal/journal-command.sh')),
            'repository' => 'file:///nowhere',
            'branch' => 'version-6',
            'opensJournal' => false,
            'commit' => new None(),
        ])->render();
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
        $waiting = array_map(basename(...), glob($this->folder().'/project-exports/request.*') ?: []);
        $claimed = glob($this->folder().'/.update/folders/claimed/*') ?: [];

        return [...$waiting, ...array_map(static fn (string $file): string => 'claimed.'.basename($file), $claimed)];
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
