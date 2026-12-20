<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Scripts;

use Domain\Projects\Tests\Support\BreaksGitLog;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\ScriptTest;
use Tests\Support\EngineTestCase;
use Tests\Support\Terminal\CopiesClient;

/**
 * The project tools run for real in a shell: sending with the history refuses a history that once held a private file
 * and one Git cannot read, before anything reaches the journal.
 */
#[ScriptTest('domain/Projects/resources/terminal/project-tools.sh')]
final class ProjectToolsScriptTest extends EngineTestCase
{
    use BreaksGitLog;
    use CopiesClient;

    /**
     * The script.
     */
    private const string SCRIPT = 'domain/Projects/resources/terminal/project-tools.sh';

    /**
     * The history folders script.
     */
    private const string HISTORY_FOLDERS_SCRIPT = 'domain/Projects/tests/Support/scripts/history-folders.sh';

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
