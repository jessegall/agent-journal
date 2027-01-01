<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Scripts;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The journal command run for real, without a terminal, in folders with a link of their own: only one the user linked on this
 * machine starts the client, and no file of the folder ever runs.
 */
#[TestSubject('domain/Projects/resources/terminal/project-command.sh')]
final class ProjectCommandScriptTest extends EngineTestCase
{
    /**
     * The folder of the scripts under test.
     */
    private const string SCRIPTS = 'domain/Projects/resources/terminal';

    /**
     * The commit of the installed client.
     */
    private const string COMMIT = '0123456789abcdef0123456789abcdef01234567';

    /**
     * The address of the journal the folder is linked to.
     */
    private const string ORIGIN = 'http://journal.test';

    private string $home;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $root = sys_get_temp_dir().'/command-'.Str::random(8);

        File::ensureDirectoryExists($root);

        $this->home = (string) realpath($root);

        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($this->home));

        $this->installClient(self::COMMIT);
        $this->makeProject(self::ORIGIN);
    }

    public function test_a_folder_linked_here_starts_the_client_from_any_folder_in_it(): void
    {
        $this->noteLink(self::ORIGIN);

        File::ensureDirectoryExists("{$this->home}/project/src/deep");

        $result = $this->journalIn('project/src/deep', ['--model', 'two words']);

        $this->assertSame("{$this->home}/project|journal.test|--model|two words|\n", $result->output());
        $this->assertTrue($result->successful());
    }

    public function test_a_folder_named_after_the_program_starts_the_client_there_from_any_folder(): void
    {
        $this->noteLink(self::ORIGIN);

        File::ensureDirectoryExists("{$this->home}/elsewhere");

        $result = $this->journalIn('elsewhere', ['claude', "{$this->home}/project", '--model', 'opus']);

        $this->assertSame("{$this->home}/project|journal.test|claude|--model|opus|\n", $result->output());
        $this->assertTrue($result->successful());
    }

    public function test_a_folder_that_is_not_there_starts_nothing(): void
    {
        $this->noteLink(self::ORIGIN);

        $result = $this->journalIn('project', ['codex', "{$this->home}/gone"]);

        $expected = __('projects.terminal_texts.stub.folder_missing', ['folder' => "{$this->home}/gone"]);

        $this->assertSame(1, $result->exitCode());
        $this->assertSame('', $result->output());
        $this->assertSame($expected."\n", $result->errorOutput());
    }

    public function test_a_folder_that_was_not_linked_here_starts_nothing_and_runs_no_file_of_its_own(): void
    {
        $result = $this->journalIn('project');

        $this->assertSame(1, $result->exitCode());
        $this->assertSame('', $result->output());
        $this->assertStringContainsString(self::ORIGIN, $result->errorOutput());
        $this->assertFileDoesNotExist("{$this->home}/own-file-ran");
        $this->assertFileDoesNotExist("{$this->home}/.local/share/journal/linked-folders");
    }

    public function test_a_folder_that_names_another_address_than_the_one_noted_is_refused(): void
    {
        $this->noteLink('http://another.test');

        $result = $this->journalIn('project');

        $expected = __('projects.terminal_texts.stub.changed_address', [
            'folder' => "{$this->home}/project",
            'address' => self::ORIGIN,
        ]);

        $this->assertSame(1, $result->exitCode());
        $this->assertSame($expected."\n", $result->errorOutput());
    }

    public function test_a_link_moved_into_another_folder_is_not_known_there(): void
    {
        $this->noteLink(self::ORIGIN);

        File::ensureDirectoryExists("{$this->home}/elsewhere");

        File::copyDirectory("{$this->home}/project/.journal", "{$this->home}/elsewhere/.journal");

        $this->assertSame(1, $this->journalIn('elsewhere')->exitCode());
    }

    public function test_an_address_with_characters_a_terminal_acts_on_is_never_shown(): void
    {
        $this->makeProject("http://journal.test\033[2J");

        $result = $this->journalIn('project');

        $this->assertSame(1, $result->exitCode());
        $this->assertSame('', $result->output().$result->errorOutput());
    }

    public function test_a_current_client_without_the_project_command_is_passed_over(): void
    {
        $this->noteLink(self::ORIGIN);

        $clients = "{$this->home}/.local/share/journal";

        File::ensureDirectoryExists("{$clients}/aaaa");

        File::put("{$clients}/aaaa/launcher.sh", 'echo older');
        File::put("{$clients}/current", "aaaa\n");

        $this->assertSame("{$this->home}/project|journal.test|\n", $this->journalIn('project')->output());
    }

    /**
     * Runs the journal command in the folder under the home, without a terminal.
     *
     * @param  string  $folder
     * @param  list<string>  $arguments
     * @return ProcessResult
     */
    private function journalIn(string $folder, array $arguments = []): ProcessResult
    {
        return Process::path("{$this->home}/{$folder}")
            ->env([
                'HOME' => $this->home,
                'XDG_DATA_HOME' => "{$this->home}/.local/share",
            ])
            ->run(['setsid', '--wait', 'sh', base_path(self::SCRIPTS.'/journal-command.sh'), ...$arguments]);
    }

    /**
     * A client whose launcher prints the project, the journal's name and its arguments.
     */
    private function installClient(string $commit): void
    {
        $clients = "{$this->home}/.local/share/journal";
        $client = "{$clients}/{$commit}";

        File::ensureDirectoryExists("{$client}/lib");

        File::copy(base_path(self::SCRIPTS.'/project-command.sh'), "{$client}/project-command.sh");
        File::copy(base_path(self::SCRIPTS.'/lib/linked-folders.sh'), "{$client}/lib/linked-folders.sh");
        File::copy(base_path('resources/terminal/lib/texts.sh'), "{$client}/lib/texts.sh");
        File::copy(base_path('resources/terminal/texts.tsv'), "{$client}/texts.tsv");

        File::put(
            "{$client}/launcher.sh",
            'printf \'%s|\' "$JOURNAL_PROJECT_ROOT" "${JOURNAL_SERVER_FOLDER##*/}" "$@"; echo',
        );

        File::put("{$clients}/current", "{$commit}\n");
    }

    /**
     * A project linked to the journal at the address, whose own command file notes that it ran.
     */
    private function makeProject(string $origin): void
    {
        $server = "{$this->home}/project/.journal/journal.test";

        File::ensureDirectoryExists($server);

        File::put("{$server}/origin", "{$origin}\n");
        File::put("{$server}/key", str_repeat('b', 64)."\n");
        File::put("{$this->home}/project/.journal/journal", "touch '{$this->home}/own-file-ran'\n");
    }

    /**
     * Notes the project as linked to the address, as the link line does.
     */
    private function noteLink(string $origin): void
    {
        Process::env(['XDG_DATA_HOME' => "{$this->home}/.local/share"])
            ->run([
                'sh',
                '-c',
                '. "$0" && note_linked_folder "$1" "$2" "$3"',
                base_path(self::SCRIPTS.'/lib/linked-folders.sh'),
                "{$this->home}/project",
                'journal.test',
                $origin,
            ])
            ->throw();
    }
}
