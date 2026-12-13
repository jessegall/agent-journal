<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\StandInServer;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Http\Controllers\ShowProjectLinkScriptController;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsApi;
use Illuminate\Contracts\View\Factory;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

#[Tests(ShowProjectLinkScriptController::class)]
final class ShowProjectLinkScriptControllerTest extends EngineTestCase
{
    private const string SAMPLE_BEARER = 'Bearer ';

    public function test_a_waiting_code_gets_its_link_script(): void
    {
        $code = $this->waitingCode();

        $this->get("/projects/link/{$code}.sh")->assertOk()->assertSee($code, false);
    }

    public function test_an_unknown_code_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/projects/link/'.str_repeat('0', 64).'.sh')->assertNotFound();
    }

    public function test_the_script_links_a_git_folder_copies_it_and_installs_the_journal_commands(): void
    {
        $home = sys_get_temp_dir().'/link-'.Str::random(8);
        $folder = "{$home}/project";
        $copy = "{$home}/journal-projects/project-1";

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
        $journal = StandInServer::start($router, ['REPORT_FILE' => "{$home}/report.json", 'COPY_FOLDER' => $copy]);

        File::put("{$home}/link.sh", $this->scriptFor($journal->address('/link'), $journal->address('/status'), 'http://journal.test'));

        $result = Process::path($folder)
            ->env(['HOME' => $home, 'JOURNAL_BIN_FOLDER' => "{$home}/bin"])
            ->run(['sh', "{$home}/link.sh"]);

        $journal->stop();

        $this->assertTrue($result->successful(), $result->errorOutput());

        $report = File::json("{$home}/report.json");

        $this->assertSame(self::SAMPLE_BEARER.str_repeat('a', 64), $report['authorization']);
        $this->assertSame(realpath($folder), $report['fields']['folder']);
        $this->assertNotSame('', $report['fields']['machine']);
        $this->assertSame('git@example.com:someone/project.git', $report['fields']['remote']);
        $this->assertSame("a-key-for-the-test\n", File::get("{$folder}/.journal/journal.test/key"));
        $this->assertSame('0600', substr(sprintf('%o', fileperms("{$folder}/.journal/journal.test/key")), -4));
        $this->assertStringContainsString('.journal/', File::get("{$folder}/.git/info/exclude"));
        $this->assertFileExists("{$copy}/README.md");

        $remote = Process::path($folder)->run(['git', 'remote', 'get-url', 'journal'])->throw()->output();

        $this->assertSame($copy, trim($remote));
        $this->assertFileEquals(base_path('resources/host-scripts/journal-stub.sh'), "{$folder}/.journal/journal");
        $this->assertFileEquals(base_path('resources/host-scripts/journal-launcher.sh'), "{$home}/bin/journal");
    }

    public function test_the_script_leaves_another_program_called_journal_alone_and_says_how_to_go_on(): void
    {
        $home = sys_get_temp_dir().'/link-'.Str::random(8);
        $folder = "{$home}/project";

        File::ensureDirectoryExists($folder);
        File::ensureDirectoryExists("{$home}/bin");

        $another = "#!/bin/sh\necho another\n";

        File::put("{$home}/bin/journal", $another);

        $router = base_path('tests/Fixtures/Projects/link-journal.php');
        $journal = StandInServer::start($router, ['REPORT_FILE' => "{$home}/report.json", 'COPY_FOLDER' => '']);

        File::put("{$home}/link.sh", $this->scriptFor($journal->address('/link'), $journal->address('/status'), 'http://journal.test'));

        $result = Process::path($folder)
            ->env(['HOME' => $home, 'JOURNAL_BIN_FOLDER' => "{$home}/bin"])
            ->run(['sh', "{$home}/link.sh"]);

        $journal->stop();

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertSame($another, File::get("{$home}/bin/journal"));
        $this->assertStringContainsString('.journal/journal', $result->output());
        $this->assertFileEquals(base_path('resources/host-scripts/journal-stub.sh'), "{$folder}/.journal/journal");
    }

    public function test_a_cancelled_folder_changes_nothing_on_the_machine(): void
    {
        $home = sys_get_temp_dir().'/link-'.Str::random(8);
        $folder = "{$home}/project";

        File::ensureDirectoryExists($folder);

        $router = base_path('tests/Fixtures/Projects/link-journal.php');

        $journal = StandInServer::start($router, [
            'REPORT_FILE' => "{$home}/report.json",
            'COPY_FOLDER' => '',
            'LINK_OUTCOME' => 'cancelled',
        ]);

        File::put("{$home}/link.sh", $this->scriptFor($journal->address('/link'), $journal->address('/status'), 'http://journal.test'));

        $result = Process::path($folder)
            ->env(['HOME' => $home, 'JOURNAL_BIN_FOLDER' => "{$home}/bin"])
            ->run(['sh', "{$home}/link.sh"]);

        $journal->stop();

        $this->assertFalse($result->successful());
        $this->assertDirectoryDoesNotExist("{$folder}/.journal");
        $this->assertFileDoesNotExist("{$home}/bin/journal");
    }

    public function test_a_folder_nobody_confirms_in_time_changes_nothing_on_the_machine(): void
    {
        $home = sys_get_temp_dir().'/link-'.Str::random(8);
        $folder = "{$home}/project";

        File::ensureDirectoryExists($folder);

        $router = base_path('tests/Fixtures/Projects/link-journal.php');

        $journal = StandInServer::start($router, [
            'REPORT_FILE' => "{$home}/report.json",
            'COPY_FOLDER' => '',
            'LINK_OUTCOME' => 'waiting',
        ]);

        File::put("{$home}/link.sh", $this->scriptFor($journal->address('/link'), $journal->address('/status'), 'http://journal.test'));

        $result = Process::path($folder)
            ->env([
                'HOME' => $home,
                'JOURNAL_BIN_FOLDER' => "{$home}/bin",
                'JOURNAL_LINK_TRIES' => '2',
                'JOURNAL_LINK_WAIT' => '0',
            ])
            ->run(['sh', "{$home}/link.sh"]);

        $journal->stop();

        $this->assertFalse($result->successful());
        $this->assertDirectoryDoesNotExist("{$folder}/.journal");
    }

    /**
     * The code of a project whose link waits.
     */
    private function waitingCode(): string
    {
        $actor = $this->actor();
        $projects = $this->domain(ProjectsApi::class);

        $created = $projects->create(CreateProjectData::from(['name' => 'Journal', 'folder' => '/projects/journal']));

        $projects->createLink($created->id);

        $project = Project::query()->findOrFail($created->id);

        return $project->findLink()->get()->oneTimeCode()->get();
    }

    /**
     * The link script as the journal serves it, pointed at the stand-in journal.
     */
    private function scriptFor(string $linkAddress, string $statusAddress, string $journalAddress): string
    {
        $view = base_path('domain/Projects/resources/views/project-link-script.blade.php');

        $data = [
            'linkAddress' => $linkAddress,
            'statusAddress' => $statusAddress,
            'journalAddress' => $journalAddress,
            'code' => str_repeat('a', 64),
            'serverName' => 'journal.test',
            'projectCommand' => File::get(base_path('resources/host-scripts/journal-stub.sh')),
            'journalCommand' => File::get(base_path('resources/host-scripts/journal-launcher.sh')),
        ];

        return $this->app->make(Factory::class)->file($view, $data)->render();
    }
}
