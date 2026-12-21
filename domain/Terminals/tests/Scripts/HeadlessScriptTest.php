<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Domain\Terminals\Tests\Support\BundlesWaiter;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\ScriptTest;
use Tests\Support\EngineTestCase;
use Tests\Support\MockServer;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A subagent without a window, run for real with a mock driver: its turns, a stop, a failure, and its start by the waiter
 * beside its parent.
 */
#[ScriptTest('domain/Terminals/resources/terminal/lib/headless.sh')]
final class HeadlessScriptTest extends EngineTestCase
{
    use BundlesWaiter;

    /**
     * What the mock driver is started with each time, after the session it goes on in.
     */
    private const string FLAGS = '--json --skip-git-repo-check --dangerously-bypass-hook-trust --model gpt-6-luna --config model_reasoning_effort="low" --skip -';

    /**
     * What the parent's waiter runs to start a subagent: it writes what it was given to the file RESULT names.
     */
    private const string LAUNCHER = 'printf "%s %s token=%s parent=%s\n" "$1" "$(cat)" "${JOURNAL_TOKEN:-}" "${JOURNAL_PARENT_PID:+known}" > "$RESULT"';

    #[TimeLimit(30, 'the script looks once a second, as it does for real')]
    public function test_every_line_is_a_turn_on_one_session_and_a_stopped_turn_is_no_failure(): void
    {
        $this->assertSame([
            'exec '.self::FLAGS.' < first line',
            'exec resume thread-1 '.self::FLAGS.' < second line',
            'exec resume thread-1 '.self::FLAGS.' < a long turn',
            'failure=',
        ], $this->turnsOfSubagent([]));
    }

    #[TimeLimit(30, 'the script looks once a second, as it does for real')]
    public function test_a_turn_the_driver_fails_ends_the_subagent_with_what_the_driver_said(): void
    {
        $turns = $this->turnsOfSubagent(['AFTER' => 'failure']);

        $this->assertSame('failure=Not signed in.', array_last($turns));
    }

    public function test_the_waiter_of_the_parent_starts_a_subagent_that_knows_nothing_of_its_parents_session(): void
    {
        $folder = sys_get_temp_dir().'/subagent-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/chat");

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => "{$folder}/report.jsonl",
            'SUBAGENT_SESSION' => 'run9',
        ]);

        File::put("{$folder}/origin", $journal->address()."\n");

        $waiter = $this->waiterIn($folder, 'codex');

        File::put(dirname($waiter).'/launcher.sh', self::LAUNCHER);

        $result = Process::env([
            'JOURNAL_ORIGIN_FILE' => "{$folder}/origin",
            'JOURNAL_SERVER_FOLDER' => $folder,
            'JOURNAL_TOKEN' => 'token-of-the-parent',
            'RESULT' => "{$folder}/result",
        ])
            ->timeout(20)
            ->run(['sh', '-c', 'sh "$0" codex "$1" & sleep 4', $waiter, "{$folder}/chat"]);

        $journal->stop();

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertSame("subagent {\"session\":\"run9\"} token= parent=known\n", File::get("{$folder}/result"));
    }

    #[TestWith(['nothing', ['on journal/ada-1', 'again on journal/ada-1']])]
    #[TestWith(['a file', ['on journal/ada-1', 'copy kept', 'branch kept', 'again on journal/ada-1']])]
    #[TestWith(['a commit', ['on journal/ada-1', 'copy kept', 'branch kept', 'again on journal/ada-1']])]
    /**
     * @param  list<string>  $expected
     */
    public function test_a_copy_goes_away_with_the_subagent_only_when_nothing_in_it_is_lost(string $left, array $expected): void
    {
        $folder = sys_get_temp_dir().'/subagent-copy-'.Str::random(8);
        $result = Process::run(['sh', base_path('tests/Fixtures/Terminals/subagent-copy.sh'), $folder, base_path(), $left]);

        $this->assertSame($expected, explode("\n", trim($result->output())), $result->errorOutput());
    }

    /**
     * The turns the mock driver took, with why the subagent ended after them.
     *
     * @param  array<string, string>  $environment
     * @return list<string>
     */
    private function turnsOfSubagent(array $environment): array
    {
        $result = Process::env($environment)->timeout(40)->run([
            'sh',
            base_path('tests/Fixtures/Terminals/headless-subagent.sh'),
            sys_get_temp_dir().'/headless-'.Str::random(8),
            base_path(),
        ]);

        $this->assertTrue($result->successful(), $result->errorOutput());

        return explode("\n", trim($result->output()));
    }
}
