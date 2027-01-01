<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use App\Drivers\Codex\CodexAccountProvider;
use Domain\Terminals\Tests\Support\BundlesWaiter;
use Illuminate\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MockServer;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A child agent without a window, run for real with a mock driver: its turns, a stop, a failure, and its start by the
 * waiter beside its parent.
 */
#[TestSubject('domain/Terminals/resources/terminal/lib/headless.sh')]
final class HeadlessScriptTest extends EngineTestCase
{
    use BundlesWaiter;

    /**
     * What the mock driver is started with each time, after the session it goes on in.
     */
    private const string FLAGS = '--json --skip-git-repo-check --model gpt-6-luna --skip -';

    /**
     * What stands above the tables in the settings of the chat, which the mock driver reads at each turn.
     */
    private const string SETTINGS = 'model_reasoning_effort = "low" sandbox_mode = "workspace-write"';

    /**
     * What stands there for every chat, below the settings of the run.
     */
    private const string LASTING = 'cli_auth_credentials_store = "file" project_doc_max_bytes = 131072 '
        .'tool_output_token_limit = 125000 check_for_update_on_startup = false';

    /**
     * The most programs a start may run from the values it was given to its driver.
     */
    private const int MOST_PROGRAMS = 10;

    /**
     * What Claude prints as a turn starts, as one is over, and as one is over while its shell still runs a command.
     */
    private const string CLAUDE_STARTED = '{"type":"system","subtype":"init","cwd":"/project"}';

    private const string CLAUDE_END = '{"duration_api_ms":6190,"stop_reason":"end_turn","type":"result","num_turns":3}';

    private const string CLAUDE_OVER = '{"type":"system","subtype":"background_tasks_changed","tasks":[]}'."\n"
        .self::CLAUDE_END;

    private const string CLAUDE_COMMAND_LEFT = '{"type":"system","subtype":"background_tasks_changed",'
        .'"tasks":[{"task_id":"b1"}]}'."\n".self::CLAUDE_END;

    /**
     * What Codex prints as a turn starts and as one is over.
     */
    private const string CODEX_STARTED = '{"type":"turn.started"}';

    private const string CODEX_OVER = '{"type":"turn.completed","usage":{}}';

    /**
     * What each driver prints as a turn is over while its program stays.
     */
    private const array STAYING_TURNS = [
        'claude' => self::CLAUDE_COMMAND_LEFT,
        'codex' => self::CODEX_OVER,
    ];

    /**
     * Whether each driver takes a message while its program runs; one that does not ends with its turn.
     */
    private const array TAKES_MESSAGES = [
        'claude' => true,
        'codex' => false,
    ];

    /**
     * A journal command that can start child agents: it writes what a child agent was given to the file RESULT names.
     */
    private const string LAUNCHER = <<<'SH'
        . "$JOURNAL_BUNDLE/lib/signed-request.sh"
        . "$JOURNAL_BUNDLE/lib/headless.sh"
        case $1 in
            subagents) start_waiting_subagents "$(head -n 1 "$JOURNAL_ORIGIN_FILE")" ;;
            subagent) printf '%s token=%s parent=%s place=%s\n' "$(cat)" "${JOURNAL_TOKEN:-}" "${JOURNAL_PARENT_PID:+known}" \
                "$(nice)" > "$RESULT" ;;
        esac
        SH;

    public function test_a_copy_failure_passes_the_shell_reason_to_the_end_report(): void
    {
        $script = <<<'SH'
            . "$1/domain/Terminals/resources/terminal/lib/headless.sh"
            load_start_values() { START_DRIVER=sh; START_BRANCH=work; START_START_BRANCH=main; }
            prepare_subagent_folder() { printf 'git: permission denied\n' >&2; return 1; }
            print_text() { printf 'Copy failed.'; }
            start_value() { printf 'token'; }
            end_chat_run() { printf 'reported: %s\n' "$2"; }
            JOURNAL_SERVER_FOLDER="$2"
            start_subagent unused
            SH;

        $result = Process::run(['sh', '-c', $script, 'sh', base_path(), sys_get_temp_dir()]);

        $this->assertSame(1, $result->exitCode());
        $this->assertSame("reported: Copy failed. git: permission denied\n", $result->output());
        $this->assertStringContainsString('git: permission denied', $result->errorOutput());
    }

    public function test_a_commit_the_folder_lacks_is_refused_before_a_copy_is_made(): void
    {
        $script = <<<'SH'
            . "$1/domain/Terminals/resources/terminal/lib/headless.sh"
            load_start_values() { START_DRIVER=sh; START_BRANCH=work; START_START_COMMIT=cccccccc; }
            prepare_subagent_folder() { printf 'a copy was made'; }
            print_text() { printf '%s %s' "$1" "$3"; }
            start_value() { printf 'token'; }
            end_chat_run() { printf 'reported: %s\n' "$2"; }
            JOURNAL_SERVER_FOLDER="$2" JOURNAL_PROJECT_ROOT="$1"
            start_subagent unused
            SH;

        $result = Process::run(['sh', '-c', $script, 'sh', base_path(), sys_get_temp_dir()]);

        $this->assertSame("reported: launcher.commit_missing cccccccc\n", $result->output());
    }

    public function test_a_child_follows_the_command_around_the_driver_that_may_start_again(): void
    {
        $folder = sys_get_temp_dir().'/headless-follows-'.Str::random(8);

        File::ensureDirectoryExists($folder);

        $script = <<<'SH'
            . "$1/domain/Terminals/resources/terminal/lib/headless.sh"
            JOURNAL_SERVER_FOLDER=$2
            send_signed() { printf '{"subagents":[{"session":"a"}]}'; }
            start_apart() { printf '%s\n' "$1" >> "$JOURNAL_SERVER_FOLDER/followed"; }
            JOURNAL_LAUNCHER_PID=4242
            start_waiting_subagents http://journal.test
            cat "$2/followed"
            SH;

        $result = Process::run(['sh', '-c', $script, 'sh', base_path(), $folder]);

        File::deleteDirectory($folder);

        $this->assertSame("4242\n", $result->output(), $result->errorOutput());
    }

    public function test_a_child_waited_on_has_a_running_process_or_a_working_subagent(): void
    {
        $folder = sys_get_temp_dir().'/headless-waited-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/processes");

        $script = <<<'SH'
            . "$1/domain/Terminals/resources/terminal/lib/headless.sh"
            tell() { is_waited_on "$2" && echo waited || echo free; }
            tell . "$2"
            sh -c 'exit 0' & ended=$!; wait "$ended"
            printf '%s\n' "$ended" > "$2/processes/a.log.pid"
            tell . "$2"
            printf '%s\n' "$$" > "$2/processes/b.log.pid"
            tell . "$2"
            rm "$2/processes/b.log.pid"
            JOURNAL_CHAT_FOLDER=$2 note_subagent "$$"
            tell . "$2"
            SH;

        $result = Process::run(['sh', '-c', $script, 'sh', base_path(), $folder]);

        File::deleteDirectory($folder);

        $this->assertSame("free\nfree\nwaited\nwaited\n", $result->output(), $result->errorOutput());
    }

    public function test_the_use_a_stream_reports_waits_for_the_next_request_once(): void
    {
        $folder = sys_get_temp_dir().'/headless-usage-'.Str::random(8);

        File::ensureDirectoryExists($folder);

        $limit = '{"type":"rate_limit_event","rate_limit_info":{}}';
        $end = '{"stop_reason":"end_turn","usage":{},"type":"result"}';

        File::put("{$folder}/turn.jsonl", "{$limit}\n{\"type\":\"assistant\"}\n{$end}\n");

        $script = <<<'SH'
            . "$1/domain/Terminals/resources/terminal/lib/headless.sh"
            printf 'acc1\n' > "$2/turn-account"
            : > "$2/turn-group"
            gather_usage "$2"
            gather_usage "$2"
            keep_turn_usage "$2" 7-a
            rm "$2/turn-group"
            gather_usage "$2"
            cat "$2/usage.sending"
            SH;

        $result = Process::run(['sh', '-c', $script, 'sh', base_path(), $folder]);

        File::deleteDirectory($folder);

        $expected = "turn running\naccount acc1\n{$limit}\nturn 7-a\naccount acc1\n{$limit}\n{$end}\n";

        $this->assertSame($expected, $result->output(), $result->errorOutput());
    }

    public function test_each_turn_of_one_program_is_reported_once(): void
    {
        $folder = sys_get_temp_dir().'/headless-turns-'.Str::random(8);

        File::ensureDirectoryExists($folder);

        $first = '{"type":"result","usage":{"output_tokens":1}}';
        $second = '{"type":"result","usage":{"output_tokens":2}}';

        File::put("{$folder}/turn.jsonl", "{$first}\n");

        $script = <<<'SH'
            . "$1/domain/Terminals/resources/terminal/lib/headless.sh"
            keep_turn_usage "$2" 7-a
            gather_usage "$2"
            printf '%s\n' "$3" >> "$2/turn.jsonl"
            keep_turn_usage "$2" 7-a
            keep_turn_usage "$2" 7-a
            gather_usage "$2"
            cat "$2/usage.sending"
            SH;

        $result = Process::run(['sh', '-c', $script, 'sh', base_path(), $folder, $second]);

        File::deleteDirectory($folder);

        $this->assertSame("turn 7-a\n{$first}\nturn 7-a-2\n{$second}\n", $result->output(), $result->errorOutput());
    }

    public function test_why_a_turn_failed_is_read_from_the_newest_turn_of_the_program_alone(): void
    {
        $folder = sys_get_temp_dir().'/headless-newest-'.Str::random(8);

        File::ensureDirectoryExists($folder);

        File::put("{$folder}/turn.jsonl", implode("\n", [
            '{"type":"assistant"}',
            '{"type":"result","is_error":true,"result":"The turn before failed."}',
            '{"type":"system","subtype":"api_retry"}',
        ])."\n");

        File::put("{$folder}/turn-from", "2\n");

        $bundle = dirname($this->waiterIn($folder, 'claude'));

        $script = <<<'SH'
            JOURNAL_BUNDLE="$1"
            print_text() { printf '%s' "$1"; }
            . "$2/domain/Terminals/resources/terminal/lib/busy-provider.sh"
            . "$JOURNAL_BUNDLE/lib/headless.sh"
            . "$JOURNAL_BUNDLE/lib/drivers/claude.sh"
            read_turn_failure "$3"
            has_turn_worked "$3" && echo worked || echo 'did nothing'
            is_turn_refused "$3" && echo refused
            SH;

        $result = Process::run(['sh', '-c', $script, 'sh', $bundle, base_path(), $folder]);

        File::deleteDirectory($folder);

        $this->assertSame("launcher.turn_failed\ndid nothing\nrefused\n", $result->output(), $result->errorOutput());
    }

    #[TestWith(['leftover'])]
    #[TestWith(['incomplete'])]
    public function test_a_copy_is_finished_before_it_takes_its_place(string $case): void
    {
        $folder = sys_get_temp_dir().'/headless-copy-'.Str::random(8);

        File::ensureDirectoryExists($folder);

        $script = <<<'SH'
            export HOME="$1"
            JOURNAL_PROJECT_ROOT="$HOME/project" COPIES="$HOME/copies"
            mkdir -p "$JOURNAL_PROJECT_ROOT" "$COPIES/work-ada" && cd "$JOURNAL_PROJECT_ROOT" || exit 1
            git init -q -b main && git config user.email ada@example.com && git config user.name Ada
            printf 'whole\n' > tracked && git add tracked && git commit -qm one
            . "$2/domain/Terminals/resources/terminal/lib/clean-copy.sh"
            . "$2/domain/Terminals/resources/terminal/lib/headless.sh"
            prepare_clean_copy() { return 1; }
            copy_terminal_guides() { :; }
            add_extra_files() { :; }
            print_text() { printf '%s\n' "$1"; }
            copy="$COPIES/work-ada/project"
            if [ "$3" = leftover ]; then
                git worktree add --no-checkout -qb work/ada "$copy.preparing" HEAD || exit 1
                printf 'leftover\n' > "$copy.preparing/leftover"
                result=$(prepare_subagent_folder work/ada main) || exit 1
                [ "$result" = "$copy" ] && [ "$(cat "$copy/tracked")" = whole ] || exit 1
                [ ! -e "$copy.preparing" ] && [ ! -e "$copy/leftover" ] || exit 1
                [ "$(git -C "$copy" branch --show-current)" = work/ada ] || exit 1
            else
                mkdir "$copy" && printf 'keep\n' > "$copy/mine"
                if prepare_subagent_folder work/ada main; then exit 1; fi
                [ "$(cat "$copy/mine")" = keep ] || exit 1
            fi
            SH;

        $result = Process::timeout(20)->run(['sh', '-c', $script, 'sh', $folder, base_path(), $case]);

        File::deleteDirectory($folder);

        $this->assertSame(0, $result->exitCode(), $result->output().$result->errorOutput());

        if ($case === 'incomplete') {
            $this->assertStringContainsString('launcher.copy_incomplete', $result->errorOutput());
        }
    }

    #[TestWith(['unstaged'])]
    #[TestWith(['staged'])]
    #[TestWith(['switched'])]
    public function test_a_copy_an_agent_worked_in_is_opened_again_as_it_stands(string $case): void
    {
        $result = $this->reopenedCopy(<<<'SH'
            case $3 in
                unstaged) rm "$copy/tracked" ;;
                staged) git -C "$copy" rm -q tracked ;;
                switched) git -C "$copy" checkout -qb elsewhere && rm "$copy/tracked" ;;
            esac
            before=$(git -C "$copy" status --porcelain)
            result=$(prepare_subagent_folder work/ada main) || exit 1
            [ "$result" = "$copy" ] && [ "$(git -C "$copy" status --porcelain)" = "$before" ] || exit 1
            SH, $case);

        $this->assertSame(0, $result->exitCode(), $result->output().$result->errorOutput());
    }

    #[TestWith(['unfilled'])]
    #[TestWith(['stranger'])]
    public function test_a_folder_that_is_no_finished_copy_of_the_project_is_left_alone(string $case): void
    {
        $result = $this->reopenedCopy(<<<'SH'
            case $3 in
                unfilled) rm "$(git -C "$copy" rev-parse --absolute-git-dir)/index" ;;
                stranger)
                    git worktree remove --force "$copy" && git init -q -b main "$HOME/other" || exit 1
                    git -C "$HOME/other" -c user.name=Ada -c user.email=ada@example.com commit -qm one --allow-empty
                    git -C "$HOME/other" worktree add -qb work/ada "$copy" || exit 1
                    ;;
            esac
            printf 'keep\n' > "$copy/mine"
            if prepare_subagent_folder work/ada main; then exit 1; fi
            [ "$(cat "$copy/mine")" = keep ] || exit 1
            SH, $case);

        $this->assertSame(0, $result->exitCode(), $result->output().$result->errorOutput());
        $this->assertStringContainsString('launcher.copy_incomplete', $result->errorOutput());
    }

    #[TimeLimit(30, 'the script looks once a second, as it does for real')]
    public function test_every_line_is_a_turn_on_one_session_and_a_stopped_turn_is_no_failure(): void
    {
        $settings = self::SETTINGS.' '.self::LASTING;

        $this->assertSame([
            'exec '.self::FLAGS." [{$settings}] < first line",
            'exec resume thread-1 '.self::FLAGS." [{$settings}] < second line",
            'exec resume thread-1 '.self::FLAGS." [{$settings}] < a long turn",
            'waiter works in the project',
            'failure=',
        ], $this->turnsOfChild([]));
    }

    #[TimeLimit(30, 'the script looks once a second, as it does for real')]
    public function test_the_end_of_a_session_is_sent_after_a_turn_that_passed_or_was_stopped_and_not_one_that_failed(): void
    {
        $turns = $this->turnsOfChild(['SESSION_ENDS' => 'yes', 'AFTER' => 'failure']);
        $ends = array_values(preg_grep('/^codex SessionEnd: /', $turns));

        $this->assertSame([
            'codex SessionEnd: end of first line',
            'codex SessionEnd: end of second line',
            'codex SessionEnd: end of a long turn',
        ], $ends);
    }

    #[TimeLimit(30, 'the script looks once a second, as it does for real')]
    public function test_a_chat_that_keeps_its_run_sends_the_end_of_a_session_only_as_its_launcher_leaves(): void
    {
        $turns = $this->turnsOfChild(['SESSION_ENDS' => 'yes', 'JOURNAL_KEEPS_RUN' => 'yes']);
        $ends = array_values(preg_grep('/^codex SessionEnd: /', $turns));

        $this->assertSame(['codex SessionEnd: end of a long turn'], $ends);
    }

    #[TimeLimit(30, 'the script looks once a second, as it does for real')]
    public function test_a_turn_waits_until_the_journal_answers(): void
    {
        $turns = $this->turnsOfChild(['ANSWERS_AT' => '3']);

        $this->assertStringEndsWith('< first line', $turns[0]);
        $this->assertContains('looks=3', $turns);
        $this->assertSame('failure=', end($turns));
    }

    #[TimeLimit(30, 'the script looks once a second, as it does for real')]
    public function test_each_turn_of_a_child_kept_from_the_web_leaves_out_the_web_search(): void
    {
        $webFlag = new CodexAccountProvider()->withoutWebFlag();
        $turns = $this->turnsOfChild(['JOURNAL_WEB_FLAG' => $webFlag]);
        $settings = self::SETTINGS.' web_search = "disabled" '.self::LASTING;

        $this->assertSame('exec '.self::FLAGS." [{$settings}] < first line", $turns[0]);
        $this->assertSame('exec resume thread-1 '.self::FLAGS." [{$settings}] < second line", $turns[1]);
    }

    #[TimeLimit(30, 'the script looks once a second, as it does for real')]
    public function test_each_turn_compacts_at_the_size_the_journal_gives(): void
    {
        $turns = $this->turnsOfChild(['CONTEXT_WINDOW' => '120000']);
        $settings = self::SETTINGS.' model_auto_compact_token_limit = 120000 '.self::LASTING;

        $this->assertSame('exec '.self::FLAGS." [{$settings}] < first line", $turns[0]);
        $this->assertSame('exec resume thread-1 '.self::FLAGS." [{$settings}] < second line", $turns[1]);
    }

    #[TimeLimit(30, 'the script looks once a second, as it does for real')]
    public function test_the_next_turn_runs_on_the_model_and_the_effort_the_user_chose_meanwhile(): void
    {
        $turns = $this->turnsOfChild(['NEXT_CHOICE' => 'gpt-6.1-terra high gpt-6-luna']);

        $this->assertStringContainsString('--model gpt-6-luna ', $turns[0]);
        $this->assertStringContainsString('model_reasoning_effort = "low"', $turns[0]);
        $this->assertStringContainsString('--model gpt-6.1-terra ', $turns[1]);
        $this->assertStringContainsString('model_reasoning_effort = "high"', $turns[1]);
    }

    #[TimeLimit(30, 'the script looks once a second, as it does for real')]
    public function test_a_turn_leaves_out_only_the_project_server_that_runs_inside_a_running_service(): void
    {
        $turns = $this->turnsOfChild(['PROJECT_SERVERS' => 'yes']);

        $this->assertStringContainsString('--skip -c mcp_servers.laravel-boost.enabled=false -', $turns[0]);
        $this->assertStringNotContainsString('mcp_servers.search', implode("\n", $turns));
    }

    #[TimeLimit(30, 'the script looks once a second, as it does for real')]
    public function test_a_child_that_may_not_skip_its_questions_only_reads(): void
    {
        $turns = $this->turnsOfChild(['SKIP_FLAG' => '']);

        $this->assertStringContainsString('sandbox_mode = "read-only"', $turns[0]);
        $this->assertStringNotContainsString('--skip ', $turns[0]);
    }

    #[TimeLimit(30, 'the script looks once a second, as it does for real')]
    public function test_codex_trusts_the_hooks_of_the_journal_and_none_of_the_project(): void
    {
        $turns = $this->turnsOfChild(['SHOW_TRUST' => 'yes']);

        $this->assertStringNotContainsString('--dangerously-bypass-hook-trust', implode("\n", $turns));

        $this->assertSame(
            ['[hooks.state."/chat/hooks.json:stop:0:0"]', 'trusted_hash = "sha256:aa"'],
            array_slice($turns, -3, 2),
        );
    }

    #[TimeLimit(30, 'the script looks once a second, as it does for real')]
    public function test_a_codex_that_gives_no_hashes_is_started_with_the_flag_that_trusts_every_hook(): void
    {
        $turns = $this->turnsOfChild([
            'OLD_CODEX' => 'yes',
            'SHOW_TRUST' => 'yes',
        ]);

        $this->assertStringContainsString('--dangerously-bypass-hook-trust', $turns[0]);
        $this->assertStringNotContainsString('trusted_hash', implode("\n", $turns));
    }

    #[TimeLimit(30, 'the script looks once a second, as it does for real')]
    public function test_a_codex_that_neither_answers_nor_ends_never_holds_up_a_turn(): void
    {
        $turns = $this->turnsOfChild([
            'STUCK_CODEX' => 'yes',
            'JOURNAL_HASH_ROUNDS' => '3',
            'SHOW_TRUST' => 'yes',
        ]);

        $this->assertStringContainsString('--dangerously-bypass-hook-trust', $turns[0]);
        $this->assertStringContainsString('< a long turn', implode("\n", $turns));
    }

    #[TimeLimit(30, 'the script looks once a second, as it does for real')]
    public function test_a_codex_that_ends_without_an_answer_starts_a_turn_at_once(): void
    {
        $turns = $this->turnsOfChild([
            'BROKEN_CODEX' => 'yes',
            'JOURNAL_HASH_ROUNDS' => '100000',
            'SHOW_TRUST' => 'yes',
        ]);

        $this->assertStringContainsString('--dangerously-bypass-hook-trust', $turns[0]);
        $this->assertStringContainsString('< a long turn', implode("\n", $turns));
    }

    #[TimeLimit(30, 'the script looks once a second, as it does for real')]
    public function test_a_turn_the_driver_fails_ends_the_child_with_the_error_of_the_driver(): void
    {
        $turns = $this->turnsOfChild(['AFTER' => 'failure']);

        $this->assertSame('failure=Not signed in.', array_last($turns));
    }

    public function test_a_child_at_rest_starts_no_program(): void
    {
        $this->assertSame(['started:', 'ended'], $this->restingChild(
            sys_get_temp_dir().'/resting-'.Str::random(8),
            'counts',
        ));
    }

    public function test_a_child_in_a_turn_starts_no_program_and_stops_at_once_when_it_is_interrupted(): void
    {
        $this->assertSame(['started:', 'stopped', 'ended'], $this->restingChild(
            sys_get_temp_dir().'/working-'.Str::random(8),
            'works',
        ));
    }

    #[DataProvider('drivers')]
    #[TimeLimit(30, 'the waiter beside the child asks the journal once a second here, as it does for real')]
    public function test_a_message_starts_a_turn_while_the_program_of_the_turn_before_stays(string $driver): void
    {
        $this->assertArrayHasKey($driver, self::STAYING_TURNS, "Add what {$driver} prints as a turn is over.");

        $lines = $this->childThatGetsAMessage($driver, 'stays', self::STAYING_TURNS[$driver]);

        $this->assertSame(['stays', 'The first line.', 'A message waits.', 'gone', 'failure='], $lines);
    }

    #[DataProvider('drivers')]
    public function test_each_driver_says_whether_it_takes_a_message_while_it_runs(string $driver): void
    {
        $this->assertArrayHasKey($driver, self::TAKES_MESSAGES, "Add whether {$driver} takes a message while it runs.");

        $folder = sys_get_temp_dir().'/headless-takes-'.Str::random(8);
        $bundle = dirname($this->waiterIn($folder, $driver));

        $script = <<<'SH'
            JOURNAL_BUNDLE="$1"
            . "$JOURNAL_BUNDLE/lib/drivers/$2.sh"
            command -v print_turn_message > /dev/null && echo yes || echo no
            SH;

        $result = Process::run(['sh', '-c', $script, 'sh', $bundle, $driver]);

        File::deleteDirectory($folder);

        $this->assertSame(self::TAKES_MESSAGES[$driver] ? "yes\n" : "no\n", $result->output(), $result->errorOutput());
    }

    /**
     * @param  list<string>  $expected
     */
    #[TestWith(['message', [
        'The first line.',
        'A message waits.',
        '--input-format stream-json',
        '--effort low',
        'the first program runs',
        'its command runs',
        'failure=',
    ]])]
    #[TestWith(['effort', [
        'The first line.',
        'A message waits.',
        '--input-format stream-json',
        '--effort low',
        '--input-format stream-json',
        '--effort high',
        'the next started after it',
        'the first program is gone',
        'its command is gone',
        'failure=',
    ]])]
    #[TestWith(['quiet', [
        'input closed',
        'The first line.',
        'A message waits.',
        '--input-format stream-json',
        '--effort low',
        '--input-format stream-json',
        '--effort low',
        'the first program is gone',
        'its command is gone',
        'failure=',
    ]])]
    #[TestWith(['ends', [
        'The first line.',
        'A message waits.',
        'ended by itself',
        'ended by itself',
        '--input-format stream-json',
        '--effort low',
        '--input-format stream-json',
        '--effort low',
        'failure=',
    ]])]
    #[TestWith(['lingers', [
        'The first line.',
        'A message waits.',
        '--input-format stream-json',
        '--effort low',
        '--input-format stream-json',
        '--effort low',
        'failure=',
    ]])]
    #[TestWith(['crashes', ['failure=The mock gave up.']])]
    #[TimeLimit(30, 'the waiter beside the child asks the journal once a second here, as it does for real')]
    public function test_a_message_goes_into_the_program_that_is_still_open(string $case, array $expected): void
    {
        $environment = [
            'CASE' => $case,
            'JOURNAL_OPEN_SECONDS' => $case === 'quiet' ? '1' : '600',
        ];

        $this->assertSame($expected, $this->childThatGetsAMessage('claude', 'takes', environment: $environment));
    }

    /**
     * @param  list<string>  $expected
     */
    #[TestWith(['no', ['A long turn.', 'session ends']])]
    #[TestWith(['yes', ['A long turn.', 'The later line.', 'session ends']])]
    #[TestWith(['', ['A long turn.', 'The later line.', 'session ends']])]
    public function test_a_line_that_waited_out_a_turn_starts_one_only_while_something_waits(
        string $waiting,
        array $expected,
    ): void {
        $folder = sys_get_temp_dir().'/stale-'.Str::random(8);

        $this->assertSame($expected, $this->restingChild($folder, 'stale', environment: ['WAITING' => $waiting]));
    }

    #[TestWith(['no', ['the line is dropped', 'no turn']])]
    #[TestWith(['yes', ['the line is taken', 'a turn']])]
    #[TestWith(['', ['the line is taken', 'a turn']])]
    public function test_the_open_program_takes_a_line_only_while_something_waits(string $waiting, array $expected): void
    {
        $folder = sys_get_temp_dir().'/feed-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/display");

        $script = <<<'SH'
            JOURNAL_DISPLAY_FOLDER="$2/display"
            . "$1/domain/Terminals/resources/terminal/lib/headless.sh"
            pull_turn_settings() { TURN_WAITING=$WAITING; }
            is_turn_choice_changed() { return 1; }
            mark_turn_input() { :; }
            write_turn_message() { echo 'a turn' > "$JOURNAL_DISPLAY_FOLDER/given"; }
            printf 'A line.' > "$JOURNAL_DISPLAY_FOLDER/wake-line"
            : > "$2/turn.jsonl"
            TURN_MESSAGES=0 QUIET_TIMER=
            feed_open_turn "$2" 1
            [ -e "$2/turn-from" ] && echo 'the line is taken' || echo 'the line is dropped'
            [ -e "$JOURNAL_DISPLAY_FOLDER/wake-line" ] && echo 'the line lies there'
            cat "$JOURNAL_DISPLAY_FOLDER/given" 2> /dev/null || echo 'no turn'
            SH;

        $result = Process::env(['WAITING' => $waiting])->run(['sh', '-c', $script, 'sh', base_path(), $folder]);

        File::deleteDirectory($folder);

        $this->assertSame($expected, explode("\n", trim($result->output())), $result->errorOutput());
    }

    #[TestWith(['no', 'no'])]
    #[TestWith(['yes', 'yes'])]
    #[TestWith(['', 'not said'])]
    #[TestWith(['gone', 'not said'])]
    public function test_the_launcher_reads_whether_something_waits_from_the_answer(
        string $waiting,
        string $expected,
    ): void {
        $folder = sys_get_temp_dir().'/waiting-'.Str::random(8);

        File::ensureDirectoryExists($folder);

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/login-journal.php'), [
            'REPORT_FILE' => "{$folder}/report",
            'TURN_WAITING' => $waiting,
        ]);

        $address = $waiting === 'gone' ? 'http://127.0.0.1:1' : $journal->address();

        File::put("{$folder}/origin", "{$address}\n");

        $script = <<<'SH'
            lib="$1/domain/Terminals/resources/terminal/lib"
            . "$1/resources/terminal/lib/signed-request.sh"
            . "$lib/headless.sh"
            JOURNAL_ORIGIN_FILE="$2/origin" JOURNAL_TOKEN=token-of-the-run TURN_WAITING=no
            [ "$3" != gone ] || send_signed() { return 7; }
            pull_turn_settings "$2"
            printf '%s' "${TURN_WAITING:-not said}"
            SH;

        $result = Process::run(['sh', '-c', $script, 'sh', base_path(), $folder, $waiting]);

        $journal->stop();
        File::deleteDirectory($folder);

        $this->assertSame($expected, $result->output(), $result->errorOutput());
    }

    /**
     * Every driver that runs without a window on the user's machine.
     *
     * @return array<string, array{string}>
     */
    public static function drivers(): array
    {
        $names = array_map(basename(...), glob(dirname(__DIR__, 4).'/resources/terminal-drivers/*', GLOB_ONLYDIR));

        return array_combine($names, array_map(static fn (string $name): array => [$name], $names));
    }

    /**
     * @param  list<string>  $lines
     */
    #[TestWith(['claude', [self::CLAUDE_STARTED, self::CLAUDE_COMMAND_LEFT], 'left open'])]
    #[TestWith(['claude', [self::CLAUDE_COMMAND_LEFT, self::CLAUDE_STARTED], 'works or closes'])]
    #[TestWith(['claude', [self::CLAUDE_STARTED, self::CLAUDE_OVER], 'works or closes, then left open'])]
    #[TestWith(['claude', [self::CLAUDE_COMMAND_LEFT, '{"type":"user","parent_tool_use_id":null}'], 'works or closes'])]
    #[TestWith(['claude', [self::CLAUDE_COMMAND_LEFT, '{"type":"user","parent_tool_use_id":"t1"}'], 'left open'])]
    #[TestWith(['codex', [self::CODEX_STARTED, self::CODEX_OVER], 'works or closes, then left open'])]
    #[TestWith(['codex', [self::CODEX_OVER, self::CODEX_STARTED], 'works or closes'])]
    #[TestWith(['claude', [self::CLAUDE_COMMAND_LEFT], 'works or closes, then left open', 'takes messages'])]
    public function test_only_a_turn_that_is_over_is_left_open(
        string $driver,
        array $lines,
        string $expected,
        string $input = '',
    ): void {
        $folder = sys_get_temp_dir().'/headless-open-'.Str::random(8);

        File::ensureDirectoryExists($folder);

        File::put("{$folder}/turn.jsonl", implode("\n", $lines)."\n");

        $bundle = dirname($this->waiterIn($folder, $driver));

        $script = <<<'SH'
            JOURNAL_BUNDLE="$1"
            . "$JOURNAL_BUNDLE/lib/headless.sh"
            . "$JOURNAL_BUNDLE/lib/running-chats.sh"
            . "$JOURNAL_BUNDLE/lib/wake/$3.sh"
            tell() { is_turn_left_open "$1" && echo 'left open' || echo 'works or closes'; }
            command -v setsid > /dev/null || set -m
            run_in_new_group tail -f /dev/null > /dev/null 2>&1 &
            until kill -0 "-$!" 2> /dev/null; do sleep 0.05; done
            printf '%s %s\n' "$!" "$(print_born "$!")" > "$2/turn-group"
            [ -z "$4" ] || printf '%s 0\n' "$!" > "$2/turn-input"
            first=$(tell "$2")
            TURN_END_SECONDS=0
            second=$(tell "$2")
            [ "$first" = "$second" ] && printf '%s' "$first" || printf '%s, then %s' "$first" "$second"
            kill "$!"
            SH;

        $result = Process::run(['sh', '-c', $script, 'sh', $bundle, $folder, $driver, $input]);

        File::deleteDirectory($folder);

        $this->assertSame($expected, $result->output(), $result->errorOutput());
    }

    #[TimeLimit(30, 'the waiter beside the child asks the journal once a second here, as it does for real')]
    public function test_a_resting_child_takes_a_message_and_ends_with_its_parent(): void
    {
        $lines = $this->childThatGetsAMessage('codex', 'lives');

        $this->assertSame(['turn: A message waits.', 'ended'], $lines);
    }

    /**
     * What the script of a child writes that rests beside its waiter and a journal that has a message for it.
     *
     * @param  string  $driver
     * @param  string  $mode
     * @param  string  $firstTurn  what the driver prints in the turn before the message
     * @param  array<string, string>  $environment
     * @return list<string>
     */
    private function childThatGetsAMessage(
        string $driver,
        string $mode,
        string $firstTurn = '',
        array $environment = [],
    ): array {
        $folder = sys_get_temp_dir().'/resting-'.Str::random(8);

        File::ensureDirectoryExists($folder);

        File::put("{$folder}/revision", '1');

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => "{$folder}/report.jsonl",
            'SIGNAL_REVISION_FILE' => "{$folder}/revision",
        ]);

        File::put("{$folder}/origin", $journal->address()."\n");

        $this->waiterIn($folder, $driver);

        $lines = $this->restingChild($folder, $mode, $firstTurn, $environment);

        $journal->stop();

        return $lines;
    }

    #[TimeLimit(30, 'the script looks once a second, as it does for real')]
    public function test_a_turn_and_a_process_go_on_when_the_parents_terminal_is_gone(): void
    {
        $lines = $this->restingChild(sys_get_temp_dir().'/outlives-'.Str::random(8), 'outlives');

        $this->assertSame(['the turn goes on', 'it stays for its process', 'ended'], $lines);
    }

    public function test_a_child_is_in_a_group_of_its_own_that_the_hangup_of_a_terminal_passes_by(): void
    {
        $folder = sys_get_temp_dir().'/hangup-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/bundle");

        File::put("{$folder}/bundle/launcher.sh", 'cat > /dev/null; printf "%s\n" "$$" > "$RESULT"; exec sleep 30');

        File::put("{$folder}/terminal.sh", <<<'SH'
            . "$1/domain/Terminals/resources/terminal/lib/headless.sh"
            JOURNAL_BUNDLE="$2/bundle" JOURNAL_SERVER_FOLDER="$2" RESULT="$2/child"
            export RESULT
            forget_driver_sessions() { :; }
            start_apart "$$" '{}'
            exec sleep 30
            SH);

        // The terminal is in a group of its own, as a shell with job control or setsid makes it.
        $script = <<<'SH'
            if command -v setsid > /dev/null 2>&1; then
                setsid sh "$2/terminal.sh" "$1" "$2" > /dev/null 2>&1 &
            else
                set -m
                sh "$2/terminal.sh" "$1" "$2" > /dev/null 2>&1 &
                set +m
            fi
            terminal=$!
            until [ -s "$2/child" ]; do sleep 0.05; done
            read -r child < "$2/child"
            kill -HUP "-$terminal"
            wait "$terminal" 2> /dev/null
            kill -0 "$child" && echo 'the child runs on'
            kill "$child"
            SH;

        $result = Process::timeout(20)->run(['sh', '-c', $script, 'sh', base_path(), $folder]);

        File::deleteDirectory($folder);

        $this->assertSame("the child runs on\n", $result->output(), $result->errorOutput());
    }

    /**
     * What the script of a child at rest writes.
     *
     * @param  string  $folder
     * @param  string  $mode
     * @param  string  $firstTurn  what the driver prints in its first turn
     * @param  array<string, string>  $environment
     * @return list<string>
     */
    private function restingChild(string $folder, string $mode, string $firstTurn = '', array $environment = []): array
    {
        $result = Process::timeout(25)->env([
            'FIRST_TURN' => $firstTurn,
            'JOURNAL_TURN_END_SECONDS' => '1',
            ...$environment,
        ])->run([
            'sh',
            base_path('tests/Fixtures/Terminals/resting-subagent.sh'),
            $folder,
            base_path(),
            $mode,
        ]);

        $this->assertTrue($result->successful(), $result->errorOutput());

        return explode("\n", trim($result->output()));
    }

    public function test_a_terminal_starts_a_child_with_the_newest_command_that_can_and_without_its_parents_session(): void
    {
        $folder = sys_get_temp_dir().'/subagent-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/chat");

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => "{$folder}/report.jsonl",
            'PROCESS_COMMAND' => File::get(base_path('domain/Terminals/resources/terminal/run-subagents.sh')),
            'SUBAGENT_SESSION' => 'run9',
            'KEEPS_PLACE' => 'yes',
        ]);

        File::put("{$folder}/origin", $journal->address()."\n");

        $waiter = $this->waiterIn($folder, 'codex');

        // The terminal is from before an update, so its own files cannot start a child.
        File::replaceInFile('start_waiting_subagents', 'start_waiting_before', "{$folder}/bundle/lib/headless.sh");

        $newest = "{$folder}/.local/share/journal/newest";

        File::ensureDirectoryExists("{$newest}/lib");

        File::copy(base_path('domain/Terminals/resources/terminal/lib/headless.sh'), "{$newest}/lib/headless.sh");
        File::copy(resource_path('terminal/lib/signed-request.sh'), "{$newest}/lib/signed-request.sh");

        File::put("{$newest}/launcher.sh", self::LAUNCHER);

        $isStarted = "test -s {$folder}/result && grep -q logins=1 {$folder}/report.jsonl";
        $driver = "sh \"\$0\" codex \"\$1\" \"\$2\" & until {$isStarted}; do sleep 0.1; done";

        $result = Process::env([
            'HOME' => $folder,
            'JOURNAL_ORIGIN_FILE' => "{$folder}/origin",
            'JOURNAL_SERVER_FOLDER' => $folder,
            'JOURNAL_TOKEN' => 'token-of-the-parent',
            'RESULT' => "{$folder}/result",
        ])
            ->timeout(20)
            ->run(['sh', '-c', $driver, $waiter, "{$folder}/chat", $folder]);

        $journal->stop();

        $this->assertTrue($result->successful(), $result->errorOutput());

        // It stands where every program of the user stands, and so do its hooks.
        $place = trim(Process::run(['nice'])->output());
        $started = "{\"session\":\"run9\"} token= parent=known place={$place}\n";

        $this->assertSame($started, File::get("{$folder}/result"));
        $this->assertStringContainsString('"body":"logins=1"', File::get("{$folder}/report.jsonl"));
    }

    public function test_a_start_reads_its_values_once_and_runs_few_programs(): void
    {
        $folder = sys_get_temp_dir().'/agent-start-'.Str::random(8);
        $script = base_path('tests/Fixtures/Terminals/agent-start-programs.sh');

        $result = Process::run(['sh', $script, $folder, base_path()]);

        $programs = array_count_values(explode("\n", trim($result->output())));

        $this->assertSame(1, $programs['jq'] ?? 0, $result->errorOutput());
        $this->assertLessThanOrEqual(self::MOST_PROGRAMS, array_sum($programs), $result->output());
    }

    #[TimeLimit(30, 'the script looks once a second, as it does for real')]
    public function test_every_turn_and_so_every_hook_of_an_agent_keeps_the_ordinary_place_of_the_programs_of_the_user(): void
    {
        $turns = $this->turnsOfChild(['SHOW_PLACE' => 'yes']);
        $places = array_values(array_filter($turns, static fn (string $line): bool => str_starts_with($line, 'place=')));
        $ordinary = trim(Process::run(['nice'])->output());

        $this->assertGreaterThan(1, count($places));
        $this->assertSame(["place={$ordinary}"], array_values(array_unique($places)));
    }

    public function test_a_child_that_starts_again_finds_its_copy_as_it_left_it(): void
    {
        $folder = sys_get_temp_dir().'/subagent-copy-'.Str::random(8);
        $script = base_path('tests/Fixtures/Terminals/subagent-copy.sh');

        $result = Process::run(['sh', $script, $folder, base_path()]);

        $this->assertSame(
            [
                'on journal/ada-1',
                'guides copied',
                'library kept',
                'from main and lamps',
                'starts at its parent',
                'starts at the named commit',
                'again on journal/ada-1',
                'one that is being made stays known',
                'made again',
                'no empty copy',
            ],
            explode("\n", trim($result->output())),
            $result->errorOutput(),
        );
    }

    public function test_a_new_copy_takes_the_extra_files_and_one_made_anew_is_told_to_the_journal(): void
    {
        $folder = sys_get_temp_dir().'/extra-files-copy-'.Str::random(8);
        $script = base_path('tests/Fixtures/Terminals/extra-files-copy.sh');

        $result = Process::run(['sh', $script, $folder, base_path()]);

        $this->assertSame(
            [
                'subagent:',
                '.env',
                'last.key',
                'kept changed',
                'nothing told',
                'made anew KEY=one',
                'http://journal/terminal/sessions/copy',
                'chat:',
                '.env',
                'last.key',
            ],
            explode("\n", trim($result->output())),
            $result->errorOutput(),
        );
    }

    public function test_the_commands_left_beside_a_chat_end_with_it_and_one_that_did_not_start_never_does(): void
    {
        $folder = sys_get_temp_dir().'/subagent-left-'.Str::random(8);

        $script = <<<'SH'
            mkdir -p "$1/chat/processes" "$1/bundle/lib"
            cp "$2/resources/terminal/lib/end-programs.sh" "$1/bundle/lib/"
            cp "$2/domain/Terminals/resources/terminal/give-way.sh" "$1/bundle/"
            JOURNAL_BUNDLE="$1/bundle"
            . "$2/domain/Terminals/resources/terminal/lib/headless.sh"
            sh -c 'sleep 60 & wait' > /dev/null 2>&1 &
            printf '%s\n' "$!" > "$1/chat/processes/one.log.pid"
            : > "$1/chat/processes/one.log.runner"
            : > "$1/chat/processes/two.log.runner"
            end_left_processes "$1/chat" && IFS= read -r stopped < "$1/chat/stopped-processes" &&
                printf 'ended %s\n' "$stopped"
            [ -f "$1/chat/processes/two.log.stop" ] && echo 'two never starts'
            end_left_processes "$1/empty" && echo 'nothing left'
            SH;

        $result = Process::timeout(20)->run(['sh', '-c', $script, 'sh', $folder, base_path()]);

        $this->assertSame("ended one\ntwo never starts\nnothing left\n", $result->output(), $result->errorOutput());
    }

    public function test_a_launcher_that_is_stopped_ends_the_turn_it_runs_with_all_it_started(): void
    {
        $folder = sys_get_temp_dir().'/stopped-turn-'.Str::random(8);

        $script = <<<'SH'
            mkdir -p "$1/bundle/lib"
            cp "$2/resources/terminal/lib/end-programs.sh" "$1/bundle/lib/"
            cp "$2/domain/Terminals/resources/terminal/give-way.sh" "$1/bundle/"
            JOURNAL_BUNDLE="$1/bundle"
            . "$2/domain/Terminals/resources/terminal/lib/headless.sh"
            sh -c 'sleep 60 & echo "$!" > "$1/child"; wait' - "$1" > /dev/null 2>&1 &
            HEADLESS_TURN=$!
            turn=$!
            mkfifo "$1/wake"
            exec 7<> "$1/wake"
            JOURNAL_DISPLAY_FOLDER="$1"
            watch_headless_turn "$1" "$turn" "$$" > /dev/null 2>&1 &
            HEADLESS_WATCH=$!
            watch=$!
            until [ -s "$1/child" ]; do :; done
            end_headless_turn
            wait "$turn" "$watch" 2> /dev/null
            kill -0 "$watch" 2> /dev/null || echo 'its watch ended'
            kill -0 "$turn" 2> /dev/null || echo 'the turn ended'
            kill -0 "$(cat "$1/child")" 2> /dev/null || echo 'what it started ended'
            end_headless_turn && echo 'nothing left'
            SH;

        $result = Process::timeout(20)->run(['sh', '-c', $script, 'sh', $folder, base_path()]);

        $this->assertSame(
            "its watch ended\nthe turn ended\nwhat it started ended\nnothing left\n",
            $result->output(),
            $result->errorOutput(),
        );
    }

    #[TestWith(['0', 'failure=Not signed in.'])]
    #[TestWith(['1', 'failure=launcher.signed_out_there'])]
    #[TimeLimit(30, 'the script looks once a second, as it does for real')]
    public function test_a_failed_turn_on_a_connected_machine_says_whether_nobody_is_signed_in_there(
        string $signedOut,
        string $failure,
    ): void {
        $turns = $this->turnsOfChild([
            'AFTER' => 'failure',
            'JOURNAL_MACHINE_RUN' => sys_get_temp_dir().'/machine-run-'.Str::random(8),
            'SIGNED_OUT' => $signedOut,
        ]);

        $this->assertSame($failure, array_last($turns));
    }

    #[TimeLimit(30, 'the script looks once a second, as it does for real')]
    public function test_a_failed_turn_beside_a_terminal_says_that_nobody_is_signed_in_there(): void
    {
        $turns = $this->turnsOfChild(['AFTER' => 'failure', 'SIGNED_OUT' => '1']);

        $this->assertSame('failure=launcher.signed_out_there', array_last($turns));
    }

    /**
     * The turns the mock driver took, with why the child agent ended after them.
     *
     * @param  array<string, string>  $environment
     * @return list<string>
     */
    private function turnsOfChild(array $environment): array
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

    /**
     * Makes the separate copy of an agent and runs the steps in it, with the case as their third word.
     */
    private function reopenedCopy(string $steps, string $case): ProcessResult
    {
        $folder = sys_get_temp_dir().'/headless-reopened-'.Str::random(8);

        File::ensureDirectoryExists($folder);

        $script = <<<'SH'
            export HOME="$1"
            JOURNAL_PROJECT_ROOT="$HOME/project" COPIES="$HOME/copies"
            mkdir -p "$JOURNAL_PROJECT_ROOT" && cd "$JOURNAL_PROJECT_ROOT" || exit 1
            git init -q -b main && git config user.email ada@example.com && git config user.name Ada
            printf 'whole\n' > tracked && git add tracked && git commit -qm one
            . "$2/domain/Terminals/resources/terminal/lib/clean-copy.sh"
            . "$2/domain/Terminals/resources/terminal/lib/headless.sh"
            prepare_clean_copy() { return 1; }
            copy_terminal_guides() { :; }
            add_extra_files() { :; }
            print_text() { printf '%s\n' "$1"; }
            copy=$(prepare_subagent_folder work/ada main) || exit 1

            SH;

        $result = Process::timeout(20)->run(['sh', '-c', $script.$steps, 'sh', $folder, base_path(), $case]);

        File::deleteDirectory($folder);

        return $result;
    }
}
