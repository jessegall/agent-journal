<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Http\Controllers\ShowProjectLinkScriptController;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsStore;
use Illuminate\Contracts\View\Factory;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process as RunningProcess;

#[Tests(ShowProjectLinkScriptController::class)]
final class ShowProjectLinkScriptControllerTest extends EngineTestCase
{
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

    public function test_the_script_links_a_git_folder_copies_it_and_adds_the_journal_command(): void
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
            ->run(['git', '-c', 'user.name=Tester', '-c', 'user.email=tester@example.com', 'commit', '--quiet', '-m', 'First'])
            ->throw();
        $port = $this->freePort();
        $journal = $this->startJournal($port, "{$home}/report.json", $copy);
        File::put("{$home}/link.sh", $this->scriptFor("http://127.0.0.1:{$port}/link", 'http://journal.test'));

        $result = Process::path($folder)
            ->env(['HOME' => $home, 'JOURNAL_BIN_FOLDER' => "{$home}/bin"])
            ->run(['sh', "{$home}/link.sh"]);
        $journal->stop();

        $this->assertTrue($result->successful(), $result->errorOutput());
        $report = File::json("{$home}/report.json");
        $this->assertSame('Bearer '.str_repeat('a', 64), $report['authorization']);
        $this->assertSame(realpath($folder), $report['fields']['folder']);
        $this->assertSame('git@example.com:someone/project.git', $report['fields']['remote']);
        $this->assertSame("a-key-for-the-test\n", File::get("{$folder}/.journal/key"));
        $this->assertStringContainsString('.journal/', File::get("{$folder}/.git/info/exclude"));
        $this->assertFileExists("{$copy}/README.md");
        $remote = Process::path($folder)->run(['git', 'remote', 'get-url', 'journal'])->throw()->output();
        $this->assertSame($copy, trim($remote));
        $named = Process::path($folder)->run(["{$home}/bin/journal"])->throw()->output();
        $this->assertStringContainsString('http://journal.test', $named);
    }

    /**
     * The code of a project whose link waits.
     */
    private function waitingCode(): string
    {
        $actor = $this->actor();
        $projects = $this->domain(ProjectsStore::class);
        $created = $projects->create($actor, new CreateProjectData('Journal', '/projects/journal'));
        $projects->createLink($actor, $created->id);
        $project = Project::query()->findOrFail($created->id);

        return $projects->linkOf($project)->get()->oneTimeCode()->get();
    }

    /**
     * The link script as the journal serves it, pointed at the stand-in journal.
     */
    private function scriptFor(string $linkAddress, string $journalAddress): string
    {
        $view = base_path('domain/Projects/resources/views/project-link-script.blade.php');
        $data = ['linkAddress' => $linkAddress, 'journalAddress' => $journalAddress, 'code' => str_repeat('a', 64)];

        return $this->app->make(Factory::class)->file($view, $data)->render();
    }

    /**
     * A port nothing listens on yet.
     */
    private function freePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $name = (string) stream_socket_get_name($socket, false);
        fclose($socket);

        return (int) substr($name, strrpos($name, ':') + 1);
    }

    /**
     * The stand-in journal, answering on the port until stopped.
     */
    private function startJournal(int $port, string $reportFile, string $copyFolder): RunningProcess
    {
        $router = base_path('tests/Fixtures/Projects/link-journal.php');
        $environment = ['REPORT_FILE' => $reportFile, 'COPY_FOLDER' => $copyFolder];
        $journal = new RunningProcess(['php', '-S', "127.0.0.1:{$port}", $router], null, $environment);
        $journal->start();

        for ($wait = 0; $wait < 50 && @fsockopen('127.0.0.1', $port) === false; $wait++) {
            usleep(100_000);
        }

        return $journal;
    }
}
