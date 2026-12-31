<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Installers;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\InstallationId;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\CreateProjectLink\CreateProjectLinkCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Installers\ProjectFolderInstaller;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\ConnectionFolderResolver;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Contracts\View\Factory;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MockServer;

#[TestSubject(ProjectFolderInstaller::class)]
final class ProjectFolderInstallerTest extends EngineTestCase
{
    private const string COMMIT = '0123456789abcdef0123456789abcdef01234567';

    private const string BEARER = 'Bearer ';

    /**
     * The installations of two journals on one machine.
     */
    private const string FIRST = '01hzzzzzzzzzzzzzzzzzzzzzz1';

    private const string SECOND = '01hzzzzzzzzzzzzzzzzzzzzzz2';

    public function test_a_waiting_code_gets_its_link_script(): void
    {
        $code = $this->waitingCode();

        $this->get("/install/{$code}")->assertOk()->assertSee($code, false);
    }

    public function test_the_script_names_its_connection_folder_from_the_journal_address_set_in_the_config(): void
    {
        config(['app.url' => 'https://journal.example.com:8443']);

        $code = $this->waitingCode();
        $installation = $this->app->make(InstallationId::class)->value();
        $names = "journal.example.com journal.example.com-8443 journal.example.com-{$installation}";

        // The script is shown on the local machine, at another address than that of the journal.
        $this->get("/install/{$code}")
            ->assertSee("SERVERS='{$names}'", false)
            ->assertSee("INSTALLATION='{$installation}'", false);
    }

    public function test_only_an_address_that_says_so_gives_a_script_that_opens_the_journal(): void
    {
        $code = $this->waitingCode();

        $this->get("/install/{$code}")->assertSee("OPENS=''", false);
        $this->get("/install/{$code}?opens=1")->assertSee("OPENS='yes'", false);
    }

    public function test_the_script_links_a_git_folder_copies_nothing_and_installs_the_journal_commands(): void
    {
        $home = sys_get_temp_dir().'/link-'.Str::random(8);
        $folder = "{$home}/project";

        File::ensureDirectoryExists($folder);

        Process::path($folder)->run(['git', 'init', '--quiet'])->throw();
        Process::path($folder)->run(['git', 'remote', 'add', 'origin', 'git@example.com:someone/project.git'])->throw();

        File::put("{$folder}/README.md", 'A project.');

        Process::path($folder)->run(['git', 'add', 'README.md'])->throw();

        Process::path($folder)
            ->run([
                'git',
                '-c',
                'user.name=Tester',
                '-c',
                'user.email=tester@example.com',
                'commit',
                '--quiet',
                '-m',
                'First',
            ])
            ->throw();

        $router = base_path('tests/Fixtures/Projects/link-journal.php');
        $journal = MockServer::start($router, ['REPORT_FILE' => "{$home}/report.json"]);

        $commit = $this->releaseIn($home);

        $linkAddress = $journal->address().'/link';
        $script = $this->scriptFor($linkAddress, 'http://journal.test', "file://{$home}/repository");

        File::put(
            "{$home}/link.sh",
            $script,
        );

        $result = Process::path($folder)
            ->env([
                'HOME' => $home,
                'JOURNAL_BIN_FOLDER' => "{$home}/bin",
                'XDG_DATA_HOME' => "{$home}/.local/share",
            ])
            ->run(['sh', "{$home}/link.sh"]);

        $journal->stop();

        $this->assertTrue($result->successful(), $result->errorOutput());

        $client = "{$home}/.local/share/journal";

        $this->assertSame("{$commit}\n", File::get("{$client}/current"));

        $this->assertFileEquals(
            base_path('domain/Terminals/resources/terminal/launcher.sh'),
            "{$client}/{$commit}/launcher.sh",
        );

        $expected = realpath($folder)."\tjournal.test\thttp://journal.test\n";

        $this->assertSame(
            $expected,
            File::get("{$client}/linked-folders"),
        );

        $this->assertSame('0600', substr(sprintf('%o', fileperms("{$client}/linked-folders")), -4));

        $actual = File::get("{$client}/{$commit}/repository");

        $this->assertSame("file://{$home}/repository\n", $actual);

        $report = File::json("{$home}/report.json");

        $this->assertSame(self::BEARER.str_repeat('a', 64), $report['authorization']);
        $this->assertSame(realpath($folder), $report['fields']['folder']);
        $this->assertNotSame('', $report['fields']['machine']);
        $this->assertSame('git@example.com:someone/project.git', $report['fields']['remote']);
        $this->assertSame("a-key-for-the-test\n", File::get("{$folder}/.journal/journal.test/key"));
        $this->assertSame('0600', substr(sprintf('%o', fileperms("{$folder}/.journal/journal.test/key")), -4));
        $this->assertStringContainsString('.journal/', File::get("{$folder}/.git/info/exclude"));

        $remotes = Process::path($folder)->run(['git', 'remote'])->throw()->output();

        $this->assertSame("origin\n", $remotes);
        $this->assertDirectoryDoesNotExist("{$home}/journal-projects");

        $this->assertFileEquals(
            base_path('domain/Projects/resources/terminal/journal-command.sh'),
            "{$folder}/.journal/journal",
        );

        $this->assertFileEquals(
            base_path('domain/Projects/resources/terminal/journal-command.sh'),
            "{$home}/bin/journal",
        );
    }

    public function test_an_older_client_is_refreshed_to_the_journals_version_and_kept_until_then(): void
    {
        $home = sys_get_temp_dir().'/link-'.Str::random(8);
        $folder = "{$home}/project";
        $client = "{$home}/.local/share/journal";

        File::ensureDirectoryExists($folder);
        File::ensureDirectoryExists("{$client}/older");

        File::put("{$client}/older/launcher.sh", 'echo older');
        File::put("{$client}/current", "older\n");

        $router = base_path('tests/Fixtures/Projects/link-journal.php');
        $journal = MockServer::start($router, ['REPORT_FILE' => "{$home}/report.json"]);
        $commit = $this->releaseIn($home);
        $linkAddress = $journal->address().'/link';

        $release = new Some($commit);
        $script = $this->scriptFor($linkAddress, 'http://journal.test', "file://{$home}/repository", $release);

        File::put("{$home}/link.sh", $script);

        $result = Process::path($folder)
            ->env([
                'HOME' => $home,
                'JOURNAL_BIN_FOLDER' => "{$home}/bin",
                'XDG_DATA_HOME' => "{$home}/.local/share",
            ])
            ->run(['sh', "{$home}/link.sh"]);

        $journal->stop();

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertSame("{$commit}\n", File::get("{$client}/current"));
        $this->assertFileExists("{$client}/{$commit}/launcher.sh");
    }

    public function test_the_command_of_version_4_gives_way_and_stays_beside_the_new_one(): void
    {
        $home = sys_get_temp_dir().'/link-'.Str::random(8);
        $older = "#!/bin/sh\n# agent-journal: the journal command. It finds the project by its folder.\n";

        $result = $this->linkedWith($home, $older);

        $command = base_path('domain/Projects/resources/terminal/journal-command.sh');

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertFileEquals($command, "{$home}/bin/journal");
        $this->assertSame($older, File::get("{$home}/bin/journal-4"));
    }

    public function test_the_script_leaves_another_driver_called_journal_alone_and_says_how_to_go_on(): void
    {
        $home = sys_get_temp_dir().'/link-'.Str::random(8);
        $folder = "{$home}/project";
        $another = "#!/bin/sh\necho another\n";

        $result = $this->linkedWith($home, $another);

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertSame($another, File::get("{$home}/bin/journal"));
        $this->assertStringNotContainsString('Installing', $result->output());
        $this->assertStringContainsString('.journal/journal', $result->output());

        $this->assertFileEquals(
            base_path('domain/Projects/resources/terminal/journal-command.sh'),
            "{$folder}/.journal/journal",
        );
    }

    public function test_a_code_the_journal_refuses_changes_nothing_on_the_machine(): void
    {
        $home = sys_get_temp_dir().'/link-'.Str::random(8);
        $folder = "{$home}/project";

        File::ensureDirectoryExists($folder);

        $journal = MockServer::start(base_path('tests/Fixtures/Projects/link-journal.php'), [
            'REPORT_FILE' => "{$home}/report.json",
            'LINK_OUTCOME' => 'refused',
        ]);

        $linkAddress = $journal->address().'/link';

        File::put("{$home}/link.sh", $this->scriptFor($linkAddress, 'http://journal.test'));

        $result = Process::path($folder)
            ->env([
                'HOME' => $home,
                'JOURNAL_BIN_FOLDER' => "{$home}/bin",
                'XDG_DATA_HOME' => "{$home}/.local/share",
            ])
            ->run(['sh', "{$home}/link.sh"]);

        $journal->stop();

        $this->assertFalse($result->successful());
        $this->assertDirectoryDoesNotExist("{$folder}/.journal");
        $this->assertFileDoesNotExist("{$home}/bin/journal");
    }

    public function test_a_subfolder_of_a_repository_keeps_the_key_out_of_git(): void
    {
        $home = $this->homeWithClient();
        $folder = "{$home}/repository/project";

        File::ensureDirectoryExists($folder);

        Process::path("{$home}/repository")->run(['git', 'init', '--quiet'])->throw();

        $result = $this->linkFrom($home, $folder, ['JOURNAL_BIN_FOLDER' => "{$home}/bin"]);

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertFileExists("{$folder}/.journal/journal.test/key");

        $untracked = Process::path("{$home}/repository")->run([
            'git',
            'status',
            '--porcelain',
            '--untracked-files=all',
        ])->throw()->output();

        $this->assertStringNotContainsString('.journal', $untracked);
    }

    public function test_an_older_journal_folder_is_renamed_to_a_backup_and_a_current_one_is_kept(): void
    {
        $home = $this->homeWithClient();
        $folder = "{$home}/project";

        File::ensureDirectoryExists("{$folder}/.journal/older");
        File::ensureDirectoryExists("{$folder}/.journal.bak");

        File::put("{$folder}/.journal/older/state", 'old');

        $result = $this->linkFrom($home, $folder, ['JOURNAL_BIN_FOLDER' => "{$home}/bin"]);

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertFileExists("{$folder}/.journal.bak.2/older/state");
        $this->assertFileDoesNotExist("{$folder}/.journal/older/state");
        $this->assertFileExists("{$folder}/.journal/journal.test/key");

        $second = $this->linkFrom($home, $folder, ['JOURNAL_BIN_FOLDER' => "{$home}/bin"]);

        $this->assertTrue($second->successful(), $second->errorOutput());
        $this->assertDirectoryDoesNotExist("{$folder}/.journal.bak.3");
        $this->assertFileExists("{$folder}/.journal/journal.test/key");
    }

    public function test_a_second_journal_on_the_same_host_gets_a_folder_of_its_own_beside_that_of_the_first(): void
    {
        $home = $this->homeWithClient();
        $folder = "{$home}/project";
        $first = "{$folder}/.journal/localhost";

        File::ensureDirectoryExists("{$first}/chats");

        // As a journal of before the installation was written down linked it.
        File::put("{$folder}/.journal/journal", "# Journal linked project script\n");
        File::put("{$first}/origin", "http://localhost:54700\n");
        File::put("{$first}/key", "key-of-the-first\n");

        $second = ['http://localhost:56700', self::SECOND];

        $this->assertTrue($this->linkTo($home, $folder, ...$second)->successful());
        $this->assertSame("http://localhost:54700\n", File::get("{$first}/origin"));
        $this->assertSame("key-of-the-first\n", File::get("{$first}/key"));
        $this->assertSame("http://localhost:56700\n", File::get("{$folder}/.journal/localhost-56700/origin"));

        $this->assertTrue($this->linkTo($home, $folder, 'http://localhost:54700', self::FIRST)->successful());
        $this->assertSame(self::FIRST."\n", File::get("{$first}/installation"));
        $this->assertDirectoryExists("{$first}/chats");

        // Each finds its own folder again, also at another address.
        $this->assertTrue($this->linkTo($home, $folder, 'https://journal.local', self::FIRST)->successful());
        $this->assertTrue($this->linkTo($home, $folder, ...$second)->successful());

        $this->assertSame("https://journal.local\n", File::get("{$first}/origin"));
        $this->assertSame(
            ['localhost', 'localhost-56700'],
            array_map(basename(...), File::directories("{$folder}/.journal")),
        );
    }

    public function test_a_journal_folder_git_already_holds_is_refused_and_no_key_is_kept(): void
    {
        $home = $this->homeWithClient();
        $folder = "{$home}/project";

        File::ensureDirectoryExists("{$folder}/.journal");

        File::put("{$folder}/.journal/notes.md", 'Notes.');

        Process::path($folder)->run(['git', 'init', '--quiet'])->throw();
        Process::path($folder)->run(['git', 'add', '.journal/notes.md'])->throw();

        $result = $this->linkFrom($home, $folder, ['JOURNAL_BIN_FOLDER' => "{$home}/bin"]);

        $this->assertFalse($result->successful());
        $this->assertFileDoesNotExist("{$folder}/.journal/journal.test/key");
    }

    public function test_the_journal_command_goes_to_a_folder_of_the_user_on_the_path(): void
    {
        $home = $this->homeWithClient();
        $folder = "{$home}/project";

        File::ensureDirectoryExists($folder);
        File::ensureDirectoryExists("{$home}/bin");

        $path = "{$home}/bin:".getenv('PATH');
        $result = $this->linkFrom($home, $folder, ['PATH' => $path]);

        $this->assertTrue($result->successful(), $result->errorOutput());

        $this->assertFileEquals(
            base_path('domain/Projects/resources/terminal/journal-command.sh'),
            "{$home}/bin/journal",
        );

        $this->assertStringNotContainsString('PATH', $result->output());
    }

    public function test_the_old_journal_function_and_its_stub_are_taken_out_and_the_rest_of_the_shell_file_stays(): void
    {
        $home = $this->homeWithClient();
        $folder = "{$home}/project";
        $kept = "export PATH=\"\$HOME/.local/bin:\$PATH\"\n";
        $old = "# >>> agent journal >>>\njournal() { \"\$HOME/.agent-journal/stub/journal\" \"\$@\"; }\n# <<< agent journal <<<\n";

        File::ensureDirectoryExists($folder);
        File::ensureDirectoryExists("{$home}/.agent-journal/stub");

        File::put("{$home}/.agent-journal/stub/journal", "#!/bin/sh\n");
        File::put("{$home}/.zshrc", $kept.$old.$kept);

        $result = $this->linkFrom($home, $folder, []);

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertSame($kept.$kept, File::get("{$home}/.zshrc"));
        $this->assertDirectoryDoesNotExist("{$home}/.agent-journal/stub");
        $this->assertStringContainsString("{$home}/.zshrc", $result->output());
    }

    public function test_a_link_that_starts_a_chat_holds_its_screen_and_gives_it_back_when_it_stops(): void
    {
        $home = sys_get_temp_dir().'/link-'.Str::random(8);

        File::ensureDirectoryExists($home);

        $script = $this->scriptFor('http://journal.test/link', 'http://journal.test');
        $functions = implode("\n", array_slice(explode("\n", rtrim($script)), 0, -1));

        File::put("{$home}/functions.sh", $functions);

        $steps = '. "$1/functions.sh"; . "$3/lib/menu.sh"; OPENS=$2; hold_menu() { : > "$(print_held_file)"; }; hold_for_journal; '
            .'is_screen_held && echo held; release_held_screen 2> /dev/null; is_screen_held || echo released';

        $screens = resource_path('terminal');
        $environment = ['TMPDIR' => $home, 'JOURNAL_BUNDLE' => $screens];
        $starting = Process::env($environment)->run(['sh', '-c', $steps, 'link', $home, 'yes', $screens]);
        $plain = Process::env($environment)->run(['sh', '-c', $steps, 'link', $home, '', $screens]);

        $this->assertSame("held\nreleased\n", $starting->output(), $starting->errorOutput());
        $this->assertSame("released\n", $plain->output(), $plain->errorOutput());
    }

    public function test_a_link_that_opens_the_journal_prints_no_line_over_its_held_screen(): void
    {
        $home = sys_get_temp_dir().'/link-'.Str::random(8);

        File::ensureDirectoryExists($home);

        $script = $this->scriptFor('http://journal.test/link', 'http://journal.test');
        $functions = implode("\n", array_slice(explode("\n", rtrim($script)), 0, -1));

        File::put("{$home}/functions.sh", $functions);

        $steps = '. "$1/functions.sh"; . "$3/lib/menu.sh"; OPENS=$2; hold_menu() { : > "$(print_held_file)"; }; hold_for_journal; '
            .'say notice; release_held_screen 2> /dev/null';

        $screens = resource_path('terminal');
        $environment = ['TMPDIR' => $home, 'JOURNAL_BUNDLE' => $screens];
        $starting = Process::env($environment)->run(['sh', '-c', $steps, 'link', $home, 'yes', $screens]);
        $plain = Process::env($environment)->run(['sh', '-c', $steps, 'link', $home, '', $screens]);

        $this->assertSame('', $starting->output(), $starting->errorOutput());
        $this->assertSame("notice\n", $plain->output(), $plain->errorOutput());
    }

    public function test_a_link_removes_its_downloads_before_the_journal_takes_its_place(): void
    {
        $home = sys_get_temp_dir().'/link-'.Str::random(8);

        File::ensureDirectoryExists("{$home}/downloads/release");

        $script = $this->scriptFor('http://journal.test/link', 'http://journal.test');
        $functions = implode("\n", array_slice(explode("\n", rtrim($script)), 0, -1));

        File::put("{$home}/functions.sh", $functions);

        // Without a terminal the journal itself cannot start here, which comes after the removal.
        $steps = '. "$1/functions.sh"; has_terminal() { :; }; private=$1/downloads; open_journal';

        Process::env(['TMPDIR' => $home])->run(['sh', '-c', $steps, 'link', $home]);

        $this->assertDirectoryDoesNotExist("{$home}/downloads");
    }

    /**
     * A home whose machine already has the journal's client, so linking downloads nothing.
     */
    private function homeWithClient(): string
    {
        $home = sys_get_temp_dir().'/link-'.Str::random(8);
        $client = "{$home}/.local/share/journal";

        File::ensureDirectoryExists("{$client}/".self::COMMIT);

        File::put("{$client}/".self::COMMIT.'/launcher.sh', "#!/bin/sh\n");
        File::put("{$client}/current", self::COMMIT."\n");

        return $home;
    }

    /**
     * Runs the link line in the folder against a journal that confirms it at once.
     *
     * @param  string  $home
     * @param  string  $folder
     * @param  array<string, string>  $environment
     * @return ProcessResult
     */
    private function linkFrom(string $home, string $folder, array $environment): ProcessResult
    {
        return $this->link(
            $home,
            $folder,
            $environment,
            'http://journal.test',
            ['journal.test'],
            self::FIRST,
        );
    }

    /**
     * Runs the link line of the journal at the address, with this installation, in the folder.
     */
    private function linkTo(string $home, string $folder, string $address, string $installation): ProcessResult
    {
        $names = ConnectionFolderResolver::namesOf($address, $installation);

        return $this->link(
            $home,
            $folder,
            ['JOURNAL_BIN_FOLDER' => "{$home}/bin"],
            $address,
            $names,
            $installation,
        );
    }

    /**
     * Runs the link line in the folder against a journal that confirms it at once.
     *
     * @param  string  $home
     * @param  string  $folder
     * @param  array<string, string>  $environment
     * @param  string  $address
     * @param  list<string>  $names
     * @param  string  $installation
     * @return ProcessResult
     */
    private function link(
        string $home,
        string $folder,
        array $environment,
        string $address,
        array $names,
        string $installation,
    ): ProcessResult {
        $router = base_path('tests/Fixtures/Projects/link-journal.php');
        $journal = MockServer::start($router, ['REPORT_FILE' => "{$home}/report.json"]);
        $linkAddress = $journal->address().'/link';

        $script = $this->scriptFor($linkAddress, $address, names: $names, installation: $installation);

        File::put("{$home}/link.sh", $script);

        $variables = [
            'HOME' => $home,
            'XDG_DATA_HOME' => "{$home}/.local/share",
            ...$environment,
        ];

        $result = Process::path($folder)->env($variables)->run(['sh', "{$home}/link.sh"]);

        $journal->stop();

        return $result;
    }

    /**
     * The code of a project whose link waits.
     */
    private function waitingCode(): string
    {
        $actor = $this->actor();

        $created = $this->dispatch(
            new CreateProjectCommand(CreateProjectData::new(name: 'Journal', folder: '/projects/journal')),
        );

        $this->dispatch(new CreateProjectLinkCommand($created->id));

        $project = Project::query()->findOrFail($created->id);

        return $project->findLink()->get()->oneTimeCode()->get();
    }

    public function test_no_text_of_the_script_holds_what_a_shell_reads_as_its_own(): void
    {
        $texts = array_filter(
            Lang::get('projects'),
            static fn (string $key): bool => str_starts_with($key, 'link_script.'),
            ARRAY_FILTER_USE_KEY,
        );

        $this->assertNotEmpty($texts);

        foreach ($texts as $key => $text) {
            $this->assertDoesNotMatchRegularExpression('/["$`\\\\]/', $text, $key);
        }
    }

    /**
     * The link script as the journal serves it, pointed at the stand-in journal.
     *
     * @param  string  $linkAddress
     * @param  string  $journalAddress
     * @param  string  $repository
     * @param  Option<string>  $commit
     * @param  list<string>  $names  the names the journal may take under .journal
     * @param  string  $installation
     * @return string
     */
    private function scriptFor(
        string $linkAddress,
        string $journalAddress,
        string $repository = 'file:///nowhere',
        Option $commit = new None(),
        array $names = ['journal.test'],
        string $installation = self::FIRST,
    ): string {
        $view = base_path('domain/Projects/resources/views/project-link-script.blade.php');

        $data = [
            'linkAddress' => $linkAddress,
            'journalAddress' => $journalAddress,
            'code' => str_repeat('a', 64),
            'serverNames' => $names,
            'installation' => $installation,
            'opensJournal' => false,
            'journalCommand' => File::get(base_path('domain/Projects/resources/terminal/journal-command.sh')),
            'repository' => $repository,
            'branch' => 'version-6',
            'commit' => $commit,
        ];

        return $this->app->make(Factory::class)->file($view, $data)->render();
    }

    /**
     * A repository under the home folder whose version-6 release holds a client of one file, as git archive makes it;
     * gives the release's commit.
     */
    private function releaseIn(string $home): string
    {
        $source = "{$home}/release-source";

        File::ensureDirectoryExists("{$source}/installer/lib");
        File::ensureDirectoryExists("{$source}/scripts/lib");
        File::ensureDirectoryExists("{$source}/domain/Terminals/resources/terminal");

        File::copy(base_path('installer/lib/client.sh'), "{$source}/installer/lib/client.sh");
        File::copy(base_path('scripts/lib/release.sh'), "{$source}/scripts/lib/release.sh");

        $terminalFiles = 'domain/Terminals/resources/terminal';

        foreach (['launcher.sh', 'run-newest.sh'] as $file) {
            File::copy(base_path("{$terminalFiles}/{$file}"), "{$source}/{$terminalFiles}/{$file}");
        }

        $projectFiles = 'domain/Projects/resources/terminal';

        File::ensureDirectoryExists("{$source}/{$projectFiles}/lib");

        foreach (['journal-command.sh', 'lib/linked-folders.sh'] as $file) {
            File::copy(base_path("{$projectFiles}/{$file}"), "{$source}/{$projectFiles}/{$file}");
        }

        File::put(
            "{$source}/installer/client-files.txt",
            "launcher.sh\t{$terminalFiles}/launcher.sh\n"
            ."run-newest.sh\t{$terminalFiles}/run-newest.sh\n"
            ."journal-command.sh\t{$projectFiles}/journal-command.sh\n"
            ."lib/linked-folders.sh\t{$projectFiles}/lib/linked-folders.sh\n",
        );

        Process::path($source)->run(['git', 'init', '--quiet'])->throw();
        Process::path($source)->run(['git', 'add', '.'])->throw();

        Process::path($source)
            ->run([
                'git',
                '-c',
                'user.name=Tester',
                '-c',
                'user.email=tester@example.com',
                'commit',
                '--quiet',
                '-m',
                'Release',
            ])
            ->throw();

        File::ensureDirectoryExists("{$home}/repository/archive/refs/heads");

        $tarball = "{$home}/repository/archive/refs/heads/version-6.tar.gz";

        Process::path($source)->run([
            'git',
            'archive',
            '--format=tar.gz',
            '--prefix=agent-journal-version-6/',
            '-o',
            $tarball,
            'HEAD',
        ])->throw();

        return trim(Process::path($source)->run(['git', 'rev-parse', 'HEAD'])->throw()->output());
    }

    /**
     * Links a project on a machine with the client installed and this program under the name journal.
     *
     * @param  string  $home
     * @param  string  $program
     * @return ProcessResult
     */
    private function linkedWith(string $home, string $program): ProcessResult
    {
        $folder = "{$home}/project";
        $client = "{$home}/.local/share/journal";

        File::ensureDirectoryExists($folder);
        File::ensureDirectoryExists("{$home}/bin");
        File::ensureDirectoryExists("{$client}/".self::COMMIT);

        File::put("{$home}/bin/journal", $program);
        File::put("{$client}/".self::COMMIT.'/launcher.sh', "#!/bin/sh\n");
        File::put("{$client}/current", self::COMMIT."\n");

        $router = base_path('tests/Fixtures/Projects/link-journal.php');
        $journal = MockServer::start($router, ['REPORT_FILE' => "{$home}/report.json"]);

        $linkAddress = $journal->address().'/link';

        File::put("{$home}/link.sh", $this->scriptFor($linkAddress, 'http://journal.test'));

        $result = Process::path($folder)
            ->env(['HOME' => $home, 'JOURNAL_BIN_FOLDER' => "{$home}/bin", 'XDG_DATA_HOME' => "{$home}/.local/share"])
            ->run(['sh', "{$home}/link.sh"]);

        $journal->stop();

        return $result;
    }
}
