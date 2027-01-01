<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ShellCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Data\ToolFrameData;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Models\ToolCard;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\States\ShellLineState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsOutsiders;
use Domain\Core\Agents\Tests\Support\StartsFolderChildren;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\FindsShellSegments;

#[TestSubject(ShellLineState::class)]
final class ShellLineStateTest extends EngineTestCase
{
    use FindsShellSegments;
    use SeedsAccounts;
    use SeedsOutsiders;
    use StartsFolderChildren;

    private const string WRAPPED_PIPELINE = '/^cd src && JOURNAL_LINE=(\w+)\.\$\$ journal-command-executor (\w+) npm start '
        .'\| JOURNAL_LINE=\1\.\$\$ journal-command-executor (\w+) tee log\.txt$/';

    private const string NPM_CI = 'npm ci';

    private const string NPM_START = 'npm start';

    private const string CAT_NOTES = 'cat notes.md';

    private const string LOOP = 'for name in a b; do cat $name; done';

    private const string REUSED_DRIVER_ID = 'toolu_7';

    public function test_a_requested_shell_line_runs_each_segment_inside_the_wrapper(): void
    {
        $actorId = $this->claudeAgentId();

        $reply = $this->shellRequestOf($actorId, 'toolu_1', 'cd src && npm start | tee log.txt');

        $this->assertMatchesRegularExpression(
            self::WRAPPED_PIPELINE,
            $reply->shellCommand->get(),
        );
    }

    #[TestWith(['sleep 30'])]
    #[TestWith(['npm test'])]
    #[TestWith(['vendor/bin/pint --test'])]
    #[TestWith(['sleep 1m && cat log.txt'])]
    #[TestWith(['cd web && npm run build'])]
    #[TestWith(['vendor/bin/pint --test domain'])]
    #[TestWith(['sleep 4; cat log.txt; sleep 4'])]
    #[TestWith(['until [ -f done ]; do read -t 4 line; done'])]
    #[TestWith(['npx prettier --check src --config settings.json'])]
    #[TestWith(['until [ -f done ]; do sleep 2; done; cat log.txt'])]
    #[TestWith(["for i in 1 2 3; do\n  curl -s localhost && break\n  sleep 1\ndone"])]
    #[TestWith(["until [ -f done ]; do python3 -c 'import time; time.sleep(4)'; done"])]
    #[TestWith(["for i in 1 2 3; do curl -s localhost && break; perl -e 'select(undef,undef,undef,4.2)'; done"])]
    public function test_a_line_that_waits_or_runs_a_test_or_build_is_refused(string $command): void
    {
        $reply = $this->shellRequestOf($this->claudeAgentId(), 'toolu_1', $command);

        $this->assertSame(HookDecision::Deny, $reply->decision);
        $this->assertTrue($reply->shellCommand->isEmpty());
    }

    #[TestWith(['npm --version'])]
    #[TestWith(['vendor/bin/pint'])]
    #[TestWith(['node --check app.js'])]
    #[TestWith(['sleep 2; cat log.txt'])]
    #[TestWith(['grep -rn "sleep 30" src'])]
    #[TestWith(['npx prettier --check src/app.ts'])]
    #[TestWith(['php -l app/User.php && sh -n run.sh'])]
    #[TestWith(['docker exec web php -l app/User.php'])]
    #[TestWith(['for i in 1 2 3; do echo $i; done; sleep 1'])]
    #[TestWith(["echo 'while true; do sleep 60; done' > wait.sh"])]
    #[TestWith(['vendor/bin/pint --test app/User.php app/Team.php'])]
    #[TestWith(["for f in a b; do perl -ne 'print if /x/' \$f; done"])]
    #[TestWith(["cat > wait.sh <<'E'\nwhile true; do sleep 60; done\nE"])]
    public function test_a_short_pause_and_a_line_that_only_names_a_wait_run(string $command): void
    {
        $reply = $this->shellRequestOf($this->claudeAgentId(), 'toolu_1', $command);

        $this->assertNotSame(HookDecision::Deny, $reply->decision);
    }

    #[TestWith(['kill -9 -1'])]
    #[TestWith(['pkill -f "cat" -n'])]
    #[TestWith(['sudo killall Finder'])]
    #[TestWith(["sh -c 'pkill -f run.sh'"])]
    #[TestWith(['kill $(pgrep -f run.sh)'])]
    #[TestWith(['pgrep node | xargs kill -9'])]
    #[TestWith(['if true; then pkill node; fi'])]
    #[TestWith(['ps ax | grep node | xargs kill'])]
    #[TestWith(['cd src; /usr/bin/pkill node; ls'])]
    #[TestWith(['for id in $(pgrep node); do kill $id; done'])]
    #[TestWith(['pgrep node | while read id; do kill "$id"; done'])]
    public function test_a_line_that_ends_programs_by_name_is_refused_on_the_machine_of_a_user(string $command): void
    {
        $reply = $this->shellRequestOf($this->claudeAgentId(TerminalDriver::class), 'toolu_1', $command);

        $this->assertSame(HookDecision::Deny, $reply->decision);
        $this->assertStringContainsString('processes_stop', $reply->reason->get());
    }

    #[TestWith(['while true; do echo %s; sleep 5; done', 'processes_start'])]
    #[TestWith(['while true; do echo %s; pkill node; done', 'processes_stop'])]
    #[TestWith(['for id in $(pgrep node); do echo %s; kill $id; done', 'processes_stop'])]
    public function test_a_loop_too_long_to_search_is_refused_too(string $command, string $tool): void
    {
        $long = sprintf($command, str_repeat('word ', 60_000));

        $reply = $this->shellRequestOf($this->claudeAgentId(TerminalDriver::class), 'toolu_1', $long);

        $this->assertSame(HookDecision::Deny, $reply->decision);
        $this->assertStringContainsString($tool, $reply->reason->get());
    }

    #[TestWith(['kill -l'])]
    #[TestWith(['kill 1234'])]
    #[TestWith(['pgrep -fl node'])]
    #[TestWith(['kill -9 1234 1235'])]
    #[TestWith(['grep -rn pkill src'])]
    #[TestWith(['kill "$(cat run.pid)"'])]
    #[TestWith(['docker exec web pkill node'])]
    #[TestWith(['for id in 12 13; do kill $id; done'])]
    #[TestWith(['if ps -p "$ID" > /dev/null; then kill "$ID"; fi'])]
    #[TestWith(['for file in src/*; do grep "pkill node" $file; done'])]
    #[TestWith(['for name in web app; do docker exec $name pkill node; done'])]
    public function test_a_line_that_ends_one_exact_program_or_one_in_a_container_runs(string $command): void
    {
        $reply = $this->shellRequestOf($this->claudeAgentId(TerminalDriver::class), 'toolu_1', $command);

        $this->assertNotSame(HookDecision::Deny, $reply->decision);
    }

    #[TestWith(['npm test', HookDecision::Neutral])]
    #[TestWith(['kill $(pgrep node)', HookDecision::Deny])]
    public function test_a_process_that_ends_programs_by_name_does_not_start(
        string $command,
        HookDecision $decision,
    ): void {
        $call = new HookCall(
            'PreToolUse',
            ['tool_input' => [
                'name' => 'tests',
                'command' => $command,
            ]],
            ToolType::Journal,
            toolName: new Some('mcp__journal__processes_start'),
            toolSummary: None::create(),
        );

        $reply = $this->dispatch(new ListenHookCommand($this->claudeAgentId(TerminalDriver::class), $call));

        $this->assertSame($decision, $reply->decision);
    }

    public function test_an_agent_in_a_container_may_end_programs_by_name(): void
    {
        $reply = $this->shellRequestOf($this->agentOn($this->codexAccount('Held'))->actorId, 'toolu_1', 'pkill node');

        $this->assertNotSame(HookDecision::Deny, $reply->decision);
    }

    #[TestWith(['env'])]
    #[TestWith(['set'])]
    #[TestWith(['ps eww'])]
    #[TestWith(['ps auxe'])]
    #[TestWith(['export -p'])]
    #[TestWith(['declare -x'])]
    #[TestWith(['ps -p 12 -E'])]
    #[TestWith(['sh -c \'env\''])]
    #[TestWith(['env | grep TOKEN'])]
    #[TestWith(['docker inspect web'])]
    #[TestWith(['docker exec web env'])]
    #[TestWith(['cat /proc/12/environ'])]
    #[TestWith(['launchctl procinfo 12'])]
    #[TestWith(['echo "$JOURNAL_TOKEN"'])]
    #[TestWith(['printenv JOURNAL_TOKEN'])]
    #[TestWith(['ps -xwwE -o pid=,ppid=,args='])]
    #[TestWith(['docker compose exec app printenv'])]
    #[TestWith(['for p in 1 2; do ps eww $p; done'])]
    #[TestWith(['tr \'\\0\' \'\\n\' < /proc/1/environ'])]
    #[TestWith(['launchctl print gui/501/com.apple.Finder'])]
    #[TestWith(['for p in 1 2; do cat /proc/$p/environ; done'])]
    #[TestWith(['docker inspect --format \'{{json .Config}}\' web'])]
    public function test_a_line_that_prints_an_environment_is_refused_on_a_machine_and_in_a_container(
        string $command,
    ): void {
        $onMachine = $this->claudeAgentId(TerminalDriver::class);
        $inContainer = $this->agentOn($this->codexAccount('Held'))->actorId;

        foreach ([$onMachine, $inContainer] as $actorId) {
            $line = $this->shellRequestOf($actorId, 'toolu_1', $command);
            $process = $this->processRequestOf($actorId, $command);

            foreach ([$line, $process] as $reply) {
                $this->assertSame(HookDecision::Deny, $reply->decision);
                $this->assertSame(__('agents.prompts.prints_environment'), $reply->reason->get());
            }
        }
    }

    #[TestWith(['ps -ef'])]
    #[TestWith(['ps aux'])]
    #[TestWith(['set -e'])]
    #[TestWith(['cat .env'])]
    #[TestWith(['ps -u ada'])]
    #[TestWith(['env FOO=1 ls'])]
    #[TestWith(['printenv HOME'])]
    #[TestWith(['ps axo pid,etime'])]
    #[TestWith(['export PATH=/bin'])]
    #[TestWith(['echo \'$JOURNAL_TOKEN\''])]
    #[TestWith(['docker image inspect web'])]
    #[TestWith(['ps -p 12 -o etime,command'])]
    #[TestWith(['docker inspect --format \'{{.State.Status}}\' web'])]
    public function test_a_line_that_prints_no_environment_runs(string $command): void
    {
        $reply = $this->shellRequestOf($this->claudeAgentId(TerminalDriver::class), 'toolu_1', $command);

        $this->assertNotSame(HookDecision::Deny, $reply->decision);
    }

    public function test_a_line_whose_secret_would_stay_a_token_is_refused_and_says_which(): void
    {
        $token = '[[secret:01jbbbbbbbbbbbbbbbbbbbbbbb]]';
        $actorId = $this->claudeAgentId();

        $left = $this->shellRequestOf($actorId, 'toolu_1', "KEY='{$token}' deploy");
        $filled = $this->shellRequestOf($actorId, 'toolu_2', "deploy '{$token}'");

        $this->assertStringContainsString($token, $left->reason->get());
        $this->assertTrue($filled->reason->isEmpty());
    }

    public function test_the_card_of_a_child_opens_what_a_message_named_to_it_while_it_works(): void
    {
        [$child, $runId] = $this->childWithRun();

        $this->dispatch(new ReceiveHookCallCommand($runId, new HookCall('SessionStart', [], ToolType::Other)));

        $this->assertSame(['/Users/ada/plans'], $this->foldersNamedTo($child));

        $inboxes = $this->domain(InboxesApi::class);
        $inboxId = $inboxes->openDirect($this->actingOwner(), $child)->id;

        Queue::fake([ReplyToMessage::class]);

        $inboxes->send($inboxId, 'Look in ~/drawings too.');

        $this->assertSame(['/Users/ada/plans', '/Users/ada/drawings'], $this->foldersNamedTo($child));
    }

    public function test_a_message_from_outside_this_journal_opens_nothing_on_the_card_of_a_child(): void
    {
        [$child, $runId] = $this->childWithRun();

        $this->dispatch(new ReceiveHookCallCommand($runId, new HookCall('SessionStart', [], ToolType::Other)));

        Queue::fake([ReplyToMessage::class]);

        $outsider = $this->outsider('Bolt');
        $inboxId = $this->sharedInbox($outsider, $this->actingOwner(), $child)->id;
        $inboxes = $this->domain(InboxesApi::class);

        $this->asActor($outsider, static fn (): mixed => $inboxes->send($inboxId, 'Look in ~/drawings too.'));

        $this->assertSame(['/Users/ada/plans'], $this->foldersNamedTo($child));
    }

    public function test_the_card_of_a_child_holds_its_folder_in_a_turn_that_starts_no_session(): void
    {
        [$child, $earlier] = $this->childWithRun();

        $this->dispatch(new EndDriverRunCommand($earlier));

        $firstRunId = $this->terminalRunOf($child, 'first');
        $call = new HookCall('UserPromptSubmit', ['cwd' => self::FOLDER], ToolType::Other);

        $this->dispatch(new ReceiveHookCallCommand($firstRunId, $call));
        $this->dispatch(new EndDriverRunCommand($firstRunId));

        $secondRunId = $this->terminalRunOf($child, 'second');

        $this->dispatch(new ReceiveHookCallCommand($secondRunId, new HookCall('UserPromptSubmit', [], ToolType::Other)));

        $this->assertTrue(ToolCard::query()->forActor($child)->sole()->holdsFor($secondRunId));
        $this->assertSame(['/Users/ada/plans'], $this->foldersNamedTo($child));
    }

    public function test_a_line_with_a_secret_is_refused_for_a_child(): void
    {
        $command = "deploy '[[secret:01jbbbbbbbbbbbbbbbbbbbbbbb]]'";

        $reply = $this->shellRequestOf($this->claudeAgentId(), 'toolu_1', $command, [
            'agent_id' => 'a63b',
            'permission_mode' => 'bypassPermissions',
        ]);

        $this->assertSame(__('agents.prompts.secret_in_started_agent'), $reply->reason->get());
    }

    public function test_a_shell_line_of_a_child_runs_inside_the_wrapper_without_the_secrets(): void
    {
        $actorId = $this->claudeAgentId();
        $command = 'deploy';

        $reply = $this->shellRequestOf($actorId, 'toolu_1', $command, [
            'agent_id' => 'a63b',
            'permission_mode' => 'bypassPermissions',
        ]);

        $this->assertMatchesRegularExpression(
            '/^JOURNAL_LINE=\w+\.\$\$ JOURNAL_LINE_LITERAL=yes journal-command-executor \w+ '
                .preg_quote($command, '/').'$/',
            $reply->shellCommand->get(),
        );

        $this->startSegmentsOf($reply);

        $this->assertTrue($this->runningSegmentOf($actorId, $command)->get()->isOfNative);
    }

    #[TestWith(['plan'])]
    #[TestWith(['default'])]
    #[TestWith(['acceptEdits'])]
    public function test_a_line_of_a_child_the_user_may_refuse_is_left_as_requested(string $permissionMode): void
    {
        $reply = $this->shellRequestOf($this->claudeAgentId(), 'toolu_1', 'npm start', [
            'agent_id' => 'a63b',
            'permission_mode' => $permissionMode,
        ]);

        $this->assertTrue($reply->shellCommand->isEmpty());
    }

    #[TestWith([StreamJsonDriver::class, 'npm test'])]
    #[TestWith([TerminalDriver::class, 'npm run build'])]
    #[TestWith([TerminalDriver::class, 'npm run check'])]
    public function test_a_child_runs_tests_builds_and_checks_as_processes(string $driver, string $command): void
    {
        $reply = $this->shellRequestOf($this->claudeAgentId($driver), 'toolu_1', $command, ['agent_id' => 'a63b']);

        $this->assertSame(HookDecision::Deny, $reply->decision);
        $this->assertTrue($reply->shellCommand->isEmpty());
    }

    public function test_the_wrapped_segments_are_kept_for_the_actor_in_line_order(): void
    {
        $actorId = $this->claudeAgentId();

        $reply = $this->shellRequestOf($actorId, 'toolu_2', 'npm ci && npm start');

        $cache = $this->app->make(ShellSegmentCache::class);

        $this->startSegmentsOf($reply);

        $install = $this->runningSegmentOf($actorId, self::NPM_CI)->get();
        $test = $this->runningSegmentOf($actorId, self::NPM_START)->get();
        $wrapped = $reply->shellCommand->get();

        $this->assertLessThan(strpos($wrapped, $test->id), strpos($wrapped, $install->id));
        $this->assertSame($actorId, $cache->actorOf($install->id)->get());
        $this->assertSame($actorId, $cache->actorOf($test->id)->get());
    }

    #[TestWith([['permission_mode' => 'bypassPermissions']])]
    #[TestWith([[
        'permission_mode' => 'bypassPermissions',
        'agent_id' => 'a63b',
    ]])]
    public function test_a_loop_gets_one_id_that_the_journal_keeps(array $payload): void
    {
        $actorId = $this->claudeAgentId();

        $line = $this->shellRequestOf($actorId, 'toolu_4', self::LOOP, $payload)->shellCommand->get();

        $this->assertStringEndsWith('; '.self::LOOP, $line);
        $this->assertMatchesRegularExpression('/^export JOURNAL_SEGMENT=\w{26};/', $line);

        $id = substr($line, strlen('export JOURNAL_SEGMENT='), 26);
        $cache = $this->app->make(ShellSegmentCache::class);

        $this->assertSame($actorId, $cache->actorOf($id)->get());
        $this->assertSame(self::LOOP, $cache->segment($id)->get()->text);
    }

    public function test_a_loop_the_user_may_refuse_is_left_as_requested(): void
    {
        $payload = ['permission_mode' => 'default'];

        $reply = $this->shellRequestOf($this->claudeAgentId(), 'toolu_5', self::LOOP, $payload);

        $this->assertTrue($reply->shellCommand->isEmpty());
    }

    #[TestWith(['plan'])]
    #[TestWith(['default'])]
    #[TestWith(['acceptEdits'])]
    public function test_a_line_the_user_may_refuse_is_left_as_requested(string $permissionMode): void
    {
        $payload = ['permission_mode' => $permissionMode];
        $secret = "deploy '[[secret:01jbbbbbbbbbbbbbbbbbbbbbbb]]'";
        $actorId = $this->claudeAgentId();

        $plain = $this->shellRequestOf($actorId, 'toolu_6', 'npm start', $payload);
        $withSecret = $this->shellRequestOf($actorId, 'toolu_8', $secret, $payload);

        $this->assertTrue($plain->shellCommand->isEmpty());
        $this->assertSame(HookDecision::Deny, $withSecret->decision);
    }

    public function test_a_line_with_nothing_to_wrap_is_left_as_requested(): void
    {
        $actorId = $this->claudeAgentId();

        $reply = $this->shellRequestOf($actorId, 'toolu_3', 'cd src');

        $this->assertTrue($reply->shellCommand->isEmpty());
    }

    public function test_a_tool_that_is_not_the_shell_is_left_as_requested(): void
    {
        $actorId = $this->claudeAgentId();

        $call = new HookCall(
            'PreToolUse',
            [],
            ToolType::Read,
            toolName: new Some('Read'),
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $reply = $this->dispatch(new ListenHookCommand($actorId, $call));

        $this->assertTrue($reply->shellCommand->isEmpty());
    }

    public function test_the_kept_segments_read_as_written_in_the_agents_working_folder(): void
    {
        $actorId = $this->claudeAgentId();
        $shell = ShellCall::requested('toolu_6', 'cat /work/app/notes.md');

        $call = new HookCall(
            'PreToolUse',
            [
                'cwd' => '/work/app',
                'permission_mode' => 'bypassPermissions',
            ],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: new Some($shell),
            toolSummary: None::create(),
        );

        $reply = $this->dispatch(new ListenHookCommand($actorId, $call));

        $this->startSegmentsOf($reply);

        $segment = $this->runningSegmentOf($actorId, self::CAT_NOTES);

        $this->assertSame(self::CAT_NOTES, $segment->get()->text);
    }

    public function test_two_requests_with_one_driver_id_keep_their_segments_apart_under_the_journals_ids(): void
    {
        $actorId = $this->claudeAgentId();

        $first = (string) Str::ulid();
        $second = (string) Str::ulid();

        $this->startSegmentsOf($this->identifiedRequestOf($actorId, $first, self::NPM_CI));
        $this->startSegmentsOf($this->identifiedRequestOf($actorId, $second, self::NPM_START));

        $this->assertSame($first, $this->runningSegmentOf($actorId, self::NPM_CI)->get()->callId);
        $this->assertSame($second, $this->runningSegmentOf($actorId, self::NPM_START)->get()->callId);
    }

    public function test_a_shell_line_of_a_driver_that_cannot_run_a_rewritten_line_is_left_as_requested(): void
    {
        $actorId = $this->agentActor()->actorId();

        $reply = $this->shellRequestOf($actorId, 'toolu_1', self::NPM_START);

        $this->assertTrue($reply->shellCommand->isEmpty());
    }

    #[TestWith(['go list /Users/ada/other'])]
    #[TestWith(['python /Users/ada/other/run.py'])]
    #[TestWith(['npm --prefix /Users/ada/other ls'])]
    #[TestWith(['ssh -i ~/.ssh/id_ed25519 build.example.com'])]
    public function test_a_line_and_a_process_that_leave_the_folder_are_refused_with_the_same_words(
        string $command,
    ): void {
        [$child] = $this->childWithRun();

        $line = $this->shellRequestOf($child->actorId(), 'toolu_1', $command, ['cwd' => self::FOLDER]);
        $process = $this->processRequestOf($child->actorId(), $command);

        $this->assertSame(HookDecision::Deny, $process->decision);
        $this->assertSame($line->reason->get(), $process->reason->get());
        $this->assertStringContainsString(self::FOLDER, $process->reason->get());
    }

    #[TestWith(['go version'])]
    #[TestWith(['npm --version'])]
    #[TestWith(['python --version'])]
    #[TestWith(['cat app/User.php'])]
    public function test_a_line_and_a_process_that_stay_in_the_folder_run(string $command): void
    {
        [$child] = $this->childWithRun();

        $line = $this->shellRequestOf($child->actorId(), 'toolu_1', $command, ['cwd' => self::FOLDER]);

        $this->assertNotSame(HookDecision::Deny, $line->decision);
        $this->assertNotSame(HookDecision::Deny, $this->processRequestOf($child->actorId(), $command)->decision);
    }

    #[TestWith(['go test ./...', 'go test /Users/ada/other/...'])]
    #[TestWith(['npm test', 'npm test --prefix /Users/ada/other'])]
    #[TestWith(['python -m pytest tests', 'python -m pytest /Users/ada/other'])]
    public function test_a_test_runs_as_a_process_only_inside_the_folder(string $inside, string $outside): void
    {
        [$child] = $this->childWithRun();

        $this->assertNotSame(HookDecision::Deny, $this->processRequestOf($child->actorId(), $inside)->decision);
        $this->assertSame(HookDecision::Deny, $this->processRequestOf($child->actorId(), $outside)->decision);
    }

    public function test_a_process_is_read_from_the_folder_it_runs_in_and_not_from_where_the_shell_stands(): void
    {
        [$child] = $this->childWithRun();

        $reply = $this->processRequestOf($child->actorId(), 'touch ../notes.md', self::FOLDER.'/app/Models');

        $this->assertSame(HookDecision::Deny, $reply->decision);
    }

    public function test_the_card_of_a_child_keeps_its_processes_in_its_folder(): void
    {
        [$child, $runId] = $this->childWithRun();

        $this->dispatch(new ReceiveHookCallCommand($runId, new HookCall('SessionStart', [], ToolType::Other)));

        $frames = ToolCard::query()->forActor($child)->sole()->card->frames;
        $rules = array_merge(...array_map(static fn (ToolFrameData $frame): array => $frame->rules, $frames));
        $reached = array_filter($rules, static fn (ToolRuleData $rule): bool => $rule->reach->isDefined());

        $this->assertContains(['processes_start'], array_map(
            static fn (ToolRuleData $rule): array => $rule->condition->journalTools,
            $reached,
        ));
    }

    public function test_a_process_of_a_child_of_its_driver_gets_no_secret(): void
    {
        $command = "deploy '[[secret:01jbbbbbbbbbbbbbbbbbbbbbbb]]'";

        $reply = $this->processRequestOf($this->claudeAgentId(), $command, payload: ['agent_id' => 'a63b']);

        $this->assertSame(__('agents.prompts.secret_in_started_agent'), $reply->reason->get());
    }

    /**
     * The answer to the actor's driver asking to start the command as a process.
     *
     * @param  string  $actorId
     * @param  string  $command
     * @param  string  $currentFolder  where its shell stands
     * @param  array<string, mixed>  $payload
     * @return HookResponse
     */
    private function processRequestOf(
        string $actorId,
        string $command,
        string $currentFolder = self::FOLDER,
        array $payload = [],
    ): HookResponse {
        $input = [
            'name' => 'work',
            'command' => $command,
        ];

        $call = new HookCall(
            'PreToolUse',
            [
                ...$payload,
                'cwd' => $currentFolder,
                'tool_input' => $input,
            ],
            ToolType::Journal,
            toolName: new Some('mcp__journal__processes_start'),
            toolSummary: None::create(),
        );

        return $this->dispatch(new ListenHookCommand($actorId, $call));
    }

    /**
     * A new Claude agent, whose driver runs a rewritten shell line.
     */
    private function claudeAgentId(string $driver = StreamJsonDriver::class): string
    {
        $this->actor();

        $agent = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: $driver, model: 'haiku', effort: 'low'),
            ),
        );

        return $agent->actorId();
    }

    /**
     * Asks to run a shell line under the reused driver id, with the id the journal gives a hook request, and gives the
     * answer.
     */
    private function identifiedRequestOf(string $actorId, string $hookId, string $command): HookResponse
    {
        $shell = ShellCall::requested(self::REUSED_DRIVER_ID, $command);

        $payload = [
            'tool_use_id' => self::REUSED_DRIVER_ID,
            'permission_mode' => 'bypassPermissions',
        ];

        $call = new HookCall(
            'PreToolUse',
            $payload,
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: new Some($shell),
            toolSummary: None::create(),
        );

        return $this->dispatch(new ListenHookCommand($actorId, $call->withHookId($hookId)));
    }

    /**
     * Starts each segment the wrapped line names, as the line does once it runs.
     */
    private function startSegmentsOf(HookResponse $reply): void
    {
        preg_match_all('/journal-command-executor (\w+) /', $reply->shellCommand->get(), $matches);

        foreach ($matches[1] as $segmentId) {
            $this->app->make(ShellSegmentCache::class)->start($segmentId, microtime(true));
        }
    }

    /**
     * The answer to the actor's driver asking to run a shell line.
     *
     * @param  string  $actorId
     * @param  string  $toolCallId
     * @param  string  $command
     * @param  array<string, mixed>  $payload
     * @return HookResponse
     */
    private function shellRequestOf(
        string $actorId,
        string $toolCallId,
        string $command,
        array $payload = [],
    ): HookResponse {
        $shell = ShellCall::requested($toolCallId, $command);

        $call = new HookCall(
            'PreToolUse',
            [
                'permission_mode' => 'bypassPermissions',
                ...$payload,
            ],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: new Some($shell),
            toolSummary: None::create(),
        );

        return $this->dispatch(new ListenHookCommand($actorId, $call));
    }

    /**
     * What the card of the agent opens to it outside its folder.
     *
     * @param  Actor  $agent
     * @return list<string>
     */
    private function foldersNamedTo(Actor $agent): array
    {
        $frames = ToolCard::query()->forActor($agent)->sole()->card->frames;
        $rules = array_merge(...array_column($frames, 'rules'));
        $stays = array_find($rules, static fn (ToolRuleData $rule): bool => $rule->reach->isDefined());

        return $stays->reach->get()->namedFolders;
    }

    /**
     * Starts a run of the agent in a terminal that says nothing of its folder, and gives its id.
     */
    private function terminalRunOf(AgentResource $agent, string $token): string
    {
        return $this->dispatch(new CreateDriverRunCommand(
            $agent->actorId(),
            'inbox:7',
            DriverRun::hashOf($token),
            $agent->driver,
            DriverRunType::Terminal,
        ))->id;
    }
}
