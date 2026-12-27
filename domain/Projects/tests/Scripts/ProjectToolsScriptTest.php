<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Scripts;

use Domain\Projects\Tests\Support\BreaksGitLog;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Terminal\CopiesClient;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The project tools run for real in a shell: sending with the history refuses a history that once held a private file
 * and one Git cannot read, before anything reaches the journal.
 */
#[TestSubject('domain/Projects/resources/terminal/project-tools.sh')]
final class ProjectToolsScriptTest extends EngineTestCase
{
    use BreaksGitLog;
    use CopiesClient;

    private const string SCRIPT = 'domain/Projects/resources/terminal/project-tools.sh';

    private const string HISTORY_FOLDERS_SCRIPT = 'domain/Projects/tests/Support/scripts/history-folders.sh';

    private const string JOURNAL_SCRIPT = 'domain/Projects/tests/Support/scripts/transfer-journal.sh';

    /**
     * The key of the linked folder in these tests.
     */
    private const string KEY = 'key-of-the-folder';

    public function test_a_history_that_once_held_a_private_file_is_not_sent(): void
    {
        $root = sys_get_temp_dir().'/tools-'.Str::random(8);

        Process::run(['sh', base_path(self::HISTORY_FOLDERS_SCRIPT), $root, 'private'])->throw();

        $result = Process::env($this->toolsEnvironment($root))->run([
            'sh',
            base_path(self::SCRIPT),
            'send',
            'transfer1',
            '--history',
        ]);

        File::deleteDirectory($root);

        $this->assertSame(2, $result->exitCode());

        $this->assertStringContainsString(
            __('projects.terminal_texts.tools.history_holds_private_file'),
            $result->errorOutput(),
        );
    }

    public function test_a_history_git_cannot_read_is_not_sent(): void
    {
        $root = sys_get_temp_dir().'/tools-'.Str::random(8);

        Process::run(['sh', base_path(self::HISTORY_FOLDERS_SCRIPT), $root])->throw();

        $environment = [...$this->toolsEnvironment($root), ...self::gitWithoutLog($root)];

        $result = Process::env($environment)->run(['sh', base_path(self::SCRIPT), 'send', 'transfer1', '--history']);

        File::deleteDirectory($root);

        $this->assertSame(2, $result->exitCode());
        $this->assertStringContainsString(__('projects.terminal_texts.tools.history_not_read'), $result->errorOutput());
    }

    #[TestWith([['preview', 'get']])]
    #[TestWith([['get', 'moved1']])]
    #[TestWith([['send', 'moved1']])]
    public function test_a_request_the_journal_refuses_leaves_nothing_behind(array $step): void
    {
        $root = $this->transferFolder();

        $result = $this->runTools($root, $step, ['REFUSES' => 'yes']);

        $arguments = File::get("{$root}/seen/arguments");
        $left = File::allFiles("{$root}/temporary", hidden: true);
        $folders = File::directories("{$root}/temporary");

        File::deleteDirectory($root);

        $this->assertSame(2, $result->exitCode());
        $this->assertSame([[], []], [$left, $folders]);
        $this->assertStringNotContainsString(self::KEY, $arguments);
    }

    #[TimeLimit(10, 'the script asks the journal once a second, as it does for real')]
    public function test_the_files_of_the_journal_arrive_and_the_ones_they_replace_are_kept(): void
    {
        $root = $this->transferFolder();

        $preview = $this->runTools($root, ['preview', 'get']);
        $get = $this->runTools($root, ['get', 'moved1']);

        $files = [
            File::get("{$root}/machine/README"),
            File::get("{$root}/server/kept/moved1/files/README"),
            trim(array_last(array_filter(explode("\n", File::get("{$root}/seen/key"))))),
        ];

        $left = File::directories("{$root}/temporary");

        File::deleteDirectory($root);

        $this->assertSame("transfer\tmoved1\nchosen\tREADME\t1\n", $preview->output());
        $this->assertSame(0, $get->exitCode(), $get->errorOutput());
        $this->assertSame(["new\n", "a\nb\n", self::KEY], $files);
        $this->assertSame([], $left);
    }

    /**
     * A folder with the project, the journal's address and key, and a journal that stands in for the real one.
     */
    private function transferFolder(): string
    {
        $root = sys_get_temp_dir().'/tools-'.Str::random(8);

        Process::run(['sh', base_path(self::HISTORY_FOLDERS_SCRIPT), $root])->throw();

        foreach (['server', 'seen', 'temporary', 'programs'] as $folder) {
            File::ensureDirectoryExists("{$root}/{$folder}");
        }

        File::put("{$root}/server/origin", "http://journal.test\n");
        File::put("{$root}/server/key", self::KEY."\n");
        File::copy(base_path(self::JOURNAL_SCRIPT), "{$root}/programs/curl");
        File::chmod("{$root}/programs/curl", 0755);

        return $root;
    }

    /**
     * Runs a step of the project tools in the folder.
     *
     * @param  string  $root
     * @param  list<string>  $step
     * @param  array<string, string>  $more
     */
    private function runTools(string $root, array $step, array $more = []): ProcessResult
    {
        $blob = trim(Process::path("{$root}/machine")->run(['git', 'hash-object', 'README'])->output());

        $environment = [
            ...$this->toolsEnvironment($root),
            'JOURNAL_SERVER_FOLDER' => "{$root}/server",
            'TMPDIR' => "{$root}/temporary",
            'SEEN' => "{$root}/seen",
            'README_NOW' => "100644 {$blob}",
            'PATH' => "{$root}/programs:".getenv('PATH'),
            ...$more,
        ];

        return Process::env($environment)->run(['sh', base_path(self::SCRIPT), ...$step]);
    }

    /**
     * What the project tools read: the bundle beside them and the project's folder, the machine's clone.
     *
     * @param  string  $root
     * @return array<string, string>
     */
    private function toolsEnvironment(string $root): array
    {
        return [
            'JOURNAL_BUNDLE' => $this->clientIn($root),
            'JOURNAL_PROJECT_ROOT' => "{$root}/machine",
        ];
    }
}
