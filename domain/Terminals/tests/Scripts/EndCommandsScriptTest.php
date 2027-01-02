<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use App\Engine\Shell\Contracts\LineWrapper;
use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Shell\Lines\Dto\WrappedLine;
use Domain\Terminals\Tests\Support\BundlesTerminalPrograms;
use Illuminate\Contracts\Process\InvokedProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Terminal\RunsContainerCommands;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The check of every minute for what commands of terminal chats left running, with real programs on this machine and in
 * the containers of a stand-in for Docker.
 */
#[TestSubject('resources/terminal/end-commands.sh')]
final class EndCommandsScriptTest extends EngineTestCase
{
    use BundlesTerminalPrograms;
    use RunsContainerCommands;

    /**
     * The folder with the bundle, the stand-in for Docker and the chats.
     */
    private string $folder;

    /**
     * What a command of the chat finds in its environment.
     *
     * @var array<string, string>
     */
    private array $environment;

    /**
     * The program the commands of a test run, told from those of other tests by its seconds.
     */
    private string $commandLine;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $seconds = random_int(100_000, 999_999);

        $this->folder = sys_get_temp_dir().'/end-commands-'.Str::random(8);
        $this->environment = $this->containerEnvironmentIn($this->folder, "{$this->folder}/chats/one");
        $this->commandLine = "sleep {$seconds}";

        $this->bundleTerminalPrograms("{$this->folder}/bundle");

        $this->beforeApplicationDestroyed(function (): void {
            $this->killCommands($this->commandLine);
            $this->killCommands("{$this->commandLine}0");

            File::deleteDirectory($this->folder);
        });
    }

    public function test_only_what_ended_commands_left_ends_while_the_chat_runs(): void
    {
        $launcher = $this->openChat();
        $endedId = (string) Str::ulid();

        $leaving = "setsid {$this->commandLine} & docker exec app sh -c '{$this->commandLine} &'";

        $this->startSegment($endedId, $leaving)->wait();

        $running = $this->startSegment((string) Str::ulid(), "docker exec app {$this->commandLine}0");

        // A program with the mark of a command that is none of this chat's.
        Process::env(['JOURNAL_SEGMENT' => (string) Str::ulid()])->start("exec {$this->commandLine}0");

        $this->awaitCommands($this->commandLine, 2);
        $this->awaitCommands("{$this->commandLine}0", 2);

        $this->look();

        $this->assertSame([], $this->runningCommands($this->commandLine));
        $this->assertCount(2, $this->runningCommands("{$this->commandLine}0"));
        $this->assertTrue($running->running());
        $this->assertSame([], File::glob("{$this->folder}/chats/one/commands/{$endedId}*"));

        $launcher->signal(SIGKILL);
    }

    public function test_every_command_ends_of_a_chat_whose_journal_command_was_killed(): void
    {
        $launcher = $this->openChat();
        $command = $this->startSegment((string) Str::ulid(), "docker exec app {$this->commandLine}");

        $this->awaitCommands($this->commandLine, 1);

        $this->look();
        $this->assertTrue($command->running());

        $launcher->signal(SIGKILL);

        $launcher->wait();

        touch("{$this->folder}/chats/.commands-checked", time() - 120);

        $this->look();

        $this->assertFalse($command->running());
        $this->assertSame([], $this->runningCommands($this->commandLine));
        $this->assertDirectoryDoesNotExist("{$this->folder}/chats/one/commands");
    }

    public function test_the_chats_are_looked_at_once_a_minute_whoever_asks(): void
    {
        $launcher = $this->openChat();

        $this->look();

        $this->startSegment((string) Str::ulid(), "setsid {$this->commandLine} &")->wait();
        $this->awaitCommands($this->commandLine, 1);

        $this->look();
        $this->assertCount(1, $this->runningCommands($this->commandLine));

        touch("{$this->folder}/chats/.commands-checked", time() - 120);

        $this->look();

        $this->assertSame([], $this->runningCommands($this->commandLine));

        $launcher->signal(SIGKILL);
    }

    #[TimeLimit(seconds: 10, reason: 'It makes copies of a project with git and clears them for real.')]
    public function test_the_round_that_clears_cleaned_up_agents_starts_few_programs_for_each(): void
    {
        $fixture = dirname(__DIR__).'/Support/count-command-sweep.sh';
        $output = Process::path(base_path())->run(['sh', $fixture, 'cleaned'])->throw()->output();
        [$round, $left] = explode("\n", trim($output));
        $cleaned = json_decode($round, true, flags: JSON_THROW_ON_ERROR);

        $this->assertLessThanOrEqual(130, $cleaned['total'], $round);

        // No program only takes words apart, or gives a name or a count the shell can give.
        foreach (['dirname', 'head', 'sed', 'tr', 'wc'] as $program) {
            $this->assertLessThanOrEqual(1, $cleaned['programs'][$program] ?? 0, $round);
        }

        $this->assertSame('{"chatsLeft":0,"copiesLeft":0}', $left);
    }

    #[TestWith(['exit 3', '3'])]
    #[TestWith(['exec sleep 100', '137'])]
    public function test_a_call_to_docker_gives_what_it_gave_and_ends_when_docker_does_not_answer(
        string $call,
        string $status,
    ): void {
        $script = <<<'SH'
            . resources/terminal/lib/container-programs.sh
            DOCKER_SECONDS=1
            run_within_limit /dev/null sh -c "$1"
            printf '%s' "$?"
            SH;

        $result = Process::path(base_path())->timeout(8)->run(['sh', '-c', $script, 'sh', $call]);

        $this->assertSame($status, $result->output());
    }

    public function test_the_sweep_of_482_chats_launches_at_most_twenty_programs_and_then_five(): void
    {
        $fixture = dirname(__DIR__).'/Support/count-command-sweep.sh';
        $output = Process::path(base_path())->run(['sh', $fixture])->throw()->output();
        $counts = explode("\n", trim($output));

        $this->assertCount(4, $counts);

        $first = json_decode($counts[0], true, flags: JSON_THROW_ON_ERROR);
        $unchanged = json_decode($counts[1], true, flags: JSON_THROW_ON_ERROR);
        $busy = json_decode($counts[2], true, flags: JSON_THROW_ON_ERROR);
        $waited = json_decode($counts[3], true, flags: JSON_THROW_ON_ERROR);

        $this->assertLessThanOrEqual(20, $first['total'], $counts[0]);
        $this->assertLessThanOrEqual(5, $unchanged['total'], $counts[1]);
        $this->assertSame(1, $first['programs']['du']);
        $this->assertArrayNotHasKey('send_folder_sizes', $busy['phases']);
        $this->assertArrayNotHasKey('sweep_copies', $busy['phases']);
        $this->assertArrayNotHasKey('sweep_dated_copies', $busy['phases']);
        $this->assertArrayHasKey('send_folder_sizes', $waited['phases']);
    }

    public function test_subagent_marks_and_context_reports_older_than_days_are_removed_and_new_ones_stay(): void
    {
        $server = "{$this->folder}/server";
        $context = "{$this->folder}/context";
        $old = time() - 4 * 86_400;

        File::ensureDirectoryExists("{$this->folder}/chats");

        File::ensureDirectoryExists("{$server}/subagents-started/old");

        File::put("{$server}/subagents-started/old/confirmed", '');

        touch("{$server}/subagents-started/old", $old);

        File::ensureDirectoryExists("{$server}/subagents-started/new");
        File::put("{$server}/subagents-started/new/confirmed", '');

        File::ensureDirectoryExists($context);
        File::put("{$context}/old.json", '{}');

        touch("{$context}/old.json", $old);

        File::put("{$context}/new.json", '{}');

        Process::env([
            ...$this->environment,
            'JOURNAL_SERVER_FOLDER' => $server,
            'JOURNAL_CONTEXT_FOLDER' => $context,
        ])
            ->run(['sh', "{$this->folder}/bundle/end-commands.sh", '--check', "{$this->folder}/chats"])
            ->throw();

        $this->assertDirectoryDoesNotExist("{$server}/subagents-started/old");
        $this->assertDirectoryExists("{$server}/subagents-started/new");
        $this->assertFileDoesNotExist("{$context}/old.json");
        $this->assertFileExists("{$context}/new.json");
    }

    public function test_a_command_that_goes_on_after_its_tool_call_ends_once_the_journal_says_it_is_over(): void
    {
        $launcher = $this->openChat();
        $leftId = (string) Str::ulid();
        $running = $this->startSegment((string) Str::ulid(), "{$this->commandLine}0");

        // A shell line such as ( node sizes.cjs & ): its own shell is gone at once, and the program goes on.
        $line = "( journal-command-executor --detach {$leftId} sh -c '{$this->commandLine} & {$this->commandLine}' & )";

        Process::env($this->environment)->run($line);

        Process::start("exec {$this->commandLine}0");

        $this->awaitCommands($this->commandLine, 2);
        $this->awaitCommands("{$this->commandLine}0", 2);

        $this->answerWith();
        $this->look('http://journal.test');
        $this->assertCount(2, $this->runningCommands($this->commandLine));

        $this->answerWith($leftId);
        $this->look('http://journal.test');

        $this->assertSame([], $this->runningCommands($this->commandLine));
        $this->assertCount(2, $this->runningCommands("{$this->commandLine}0"));
        $this->assertTrue($running->running());
        $this->assertStringContainsString("swept={$leftId}\n", File::get("{$this->folder}/requests"));

        $launcher->signal(SIGKILL);
    }

    public function test_what_an_agent_that_is_gone_left_ends_also_when_it_ignores_the_request(): void
    {
        $id = (string) Str::ulid();
        $unknownId = (string) Str::ulid();

        // It starts another program, without the mark, when it is asked to end.
        File::put("{$this->folder}/sheet.sh", <<<SH
            trap 'env -i {$this->commandLine} &' TERM
            {$this->commandLine} &
            while :; do sleep 0.2; done
            SH);

        $command = $this->startSegment($id, "sh {$this->folder}/sheet.sh");

        $this->startSegment($unknownId, "{$this->commandLine}0");

        $this->awaitCommands($this->commandLine, 1);
        $this->awaitCommands("{$this->commandLine}0", 1);

        // The chat of the agent was taken away, so only the id says whose it is.
        File::deleteDirectory("{$this->folder}/chats/one");

        $this->answerWith($id);
        $this->look('http://journal.test');

        $this->assertFalse($command->running());
        $this->assertSame([], $this->runningCommands($this->commandLine));
        $this->assertSame([], $this->runningCommands("sh {$this->folder}/sheet.sh"));
        $this->assertCount(1, $this->runningCommands("{$this->commandLine}0"));
    }

    public function test_what_a_loop_left_ends_also_when_its_own_shell_goes_on_with_it(): void
    {
        $launcher = $this->openChat();

        // Only a subshell goes on, which starts the program again each time it ends.
        $line = $this->markedLine("for one in 1 2; do ( while :; do {$this->commandLine}; done & ); done");

        Process::env($this->environment)->run($line->source)->throw();

        $this->awaitCommands($this->commandLine, 2);

        $this->answerWith($line->segments[0]->id);
        $this->look('http://journal.test');

        $this->assertSame([], $this->runningCommands($this->commandLine));
        $this->assertStringContainsString("swept={$line->segments[0]->id}\n", File::get("{$this->folder}/requests"));

        $launcher->signal(SIGKILL);
    }

    public function test_a_loop_that_runs_is_left_alone_and_ends_in_its_container_once_it_is_gone(): void
    {
        $launcher = $this->openChat();
        $line = $this->markedLine("for one in 1 2; do docker exec app {$this->commandLine}; done");
        $command = Process::env($this->environment)->start(['sh', '-c', $line->source]);

        $this->awaitCommands($this->commandLine, 1);
        $this->look();

        $this->assertTrue($command->running());
        $this->assertCount(1, $this->runningCommands($this->commandLine));

        $command->signal(SIGKILL);

        $command->wait();

        File::delete("{$this->folder}/chats/.commands-checked");

        $this->look();

        $this->assertSame([], $this->runningCommands($this->commandLine));
        $this->assertSame([], File::glob("{$this->folder}/chats/one/commands/*"));

        $launcher->signal(SIGKILL);
    }

    public function test_a_container_stops_once_its_agent_is_over_and_goes_with_the_copy_it_was_started_in(): void
    {
        $launcher = $this->openChat();
        $runId = (string) Str::ulid();
        $copy = "{$this->folder}/.local/share/journal/worktrees/copy";
        $commands = "{$this->folder}/chats/{$runId}/commands";

        File::ensureDirectoryExists($copy);
        File::ensureDirectoryExists($commands);

        $this->environment['HOME'] = $this->folder;

        $this->answerWith();

        $this->look('http://journal.test');

        Process::env([
            ...$this->environment,
            'JOURNAL_COMMANDS_FOLDER' => $commands,
        ])
            ->path($copy)
            ->run(['journal-command-executor', (string) Str::ulid(), 'docker', 'run', '-d', 'app'])
            ->throw();

        $this->answerWith();
        $this->look('http://journal.test');
        $this->assertStringContainsString('state=running', $this->containers());

        $this->answerWith($runId);
        $this->look('http://journal.test');
        $this->assertStringContainsString('state=exited', $this->containers());

        File::deleteDirectory($copy);

        $this->answerWith($runId);
        $this->look('http://journal.test');

        $this->assertSame('', $this->containers());

        $this->assertStringContainsString("run={$runId}&stopped=app&removed=\n", $this->requests());
        $this->assertStringContainsString("run={$runId}&stopped=&removed=app\n", $this->requests());

        $launcher->signal(SIGKILL);
    }

    public function test_what_a_lost_command_left_in_a_container_ends_and_the_journal_gets_its_name(): void
    {
        $launcher = $this->openChat();
        $runId = (string) Str::ulid();

        $this->limitOrphansTo("{$this->folder}/bundle", $this->commandLine);
        $this->sweepRecentStartsIn("{$this->folder}/bundle");
        $this->startContainer($runId, 'x-web');

        $left = $this->startSegment((string) Str::ulid(), "docker exec x-web sh -c '(env -i {$this->commandLine} &)'");

        $left->wait();

        $this->awaitCommands($this->commandLine, 1);

        // The machine went down before the command could end, so nothing leads to what it left.
        File::cleanDirectory("{$this->folder}/chats/one/commands");

        $running = $this->startSegment((string) Str::ulid(), "docker exec x-web {$this->commandLine}0");

        $this->awaitCommands("{$this->commandLine}0", 1);

        $this->answerWith();
        $this->look('http://journal.test');

        $this->assertSame([], $this->runningCommands($this->commandLine));
        $this->assertTrue($running->running());
        $this->assertStringContainsString("sweptRun={$runId}&left=x-web|0:sleep\n", $this->requests());

        $launcher->signal(SIGKILL);
    }

    public function test_the_containers_an_agent_at_rest_does_not_use_stop(): void
    {
        $launcher = $this->openChat();
        $userAgentRunId = (string) Str::ulid();
        $childRunId = (string) Str::ulid();

        $this->startContainer($userAgentRunId, 'one-test-php');
        $this->startContainer($userAgentRunId, 'one-web');
        $this->startContainer($childRunId, 'two-web');
        $this->startContainer($childRunId, 'two-db');

        $this->startSegment((string) Str::ulid(), "docker exec two-db {$this->commandLine}");

        $this->awaitCommands($this->commandLine, 1);

        $this->answer([
            'idleTests' => [$userAgentRunId],
            'idle' => [$childRunId],
        ]);

        $this->look('http://journal.test');

        $this->assertSame(['one-web', 'two-db'], $this->runningContainers());
        $this->assertStringContainsString("run={$userAgentRunId}&stopped=one-test-php&removed=\n", $this->requests());
        $this->assertStringContainsString("run={$childRunId}&stopped=two-web&removed=\n", $this->requests());

        $launcher->signal(SIGKILL);
    }

    public function test_a_copy_that_is_gone_takes_its_networks_and_the_nameless_image_of_its_container(): void
    {
        $runId = (string) Str::ulid();
        $copies = "{$this->folder}/.local/share/journal/worktrees";
        $commands = "{$this->folder}/chats/{$runId}/commands";
        $networks = "{$this->folder}/containers.networks";

        File::ensureDirectoryExists($commands);

        $this->environment['HOME'] = $this->folder;

        $lines = [
            'gone' => [['network', 'create', 'left'], ['run', '-d', 'app']],
            'used' => [['network', 'create', 'kept']],
        ];

        foreach ($lines as $copy => $commandsOfCopy) {
            File::ensureDirectoryExists("{$copies}/{$copy}");

            foreach ($commandsOfCopy as $words) {
                Process::env([
                    ...$this->environment,
                    'JOURNAL_COMMANDS_FOLDER' => $commands,
                ])
                    ->path("{$copies}/{$copy}")
                    ->run(['journal-command-executor', (string) Str::ulid(), 'docker', ...$words])
                    ->throw();
            }
        }

        File::deleteDirectory("{$copies}/gone");

        $this->answerWith($runId);
        $this->look('http://journal.test');

        $this->assertSame('', $this->containers());
        $this->assertStringStartsWith('image-', File::get("{$this->folder}/containers.images"));
        $this->assertSame("kept|{$copies}/used\n", File::get($networks));
    }

    public function test_the_journal_gets_the_compose_projects_that_run_from_copies_every_five_minutes(): void
    {
        $this->environment['HOME'] = $this->folder;

        File::put("{$this->folder}/docker-projects", <<<TEXT
            second-journal|{$this->folder}/.local/share/journal/worktrees/journal-ada-x1/project
            second-journal|{$this->folder}/.local/share/journal/worktrees/journal-ada-x1/project
            shop|{$this->folder}/projects/shop

            TEXT);

        $this->answerWith();
        $this->look('http://journal.test');
        $this->answerWith();
        $this->look('http://journal.test');

        $this->assertSame(1, substr_count($this->requests(), "projects=journal/ada-x1:second-journal\n"));
    }

    public function test_after_a_start_of_the_journal_one_look_names_the_chats_and_all_that_still_runs(): void
    {
        $launcher = $this->openChat();
        $chatId = (string) Str::ulid();
        $processId = (string) Str::ulid();
        $segmentId = (string) Str::ulid();

        File::ensureDirectoryExists("{$this->folder}/chats/{$chatId}");

        File::put("{$this->folder}/run-process.sh", "{$this->commandLine}0\n");

        Process::start([
            'sh',
            "{$this->folder}/run-process.sh",
            'x',
            "{$this->folder}/chats/{$chatId}",
            $processId,
            'y',
        ]);

        $this->startSegment($segmentId, $this->commandLine);

        $this->awaitCommands($this->commandLine, 1);

        File::put("{$this->folder}/chats/.journal-started", "1700000000\n");

        $this->answerWith();

        $this->look('http://journal.test');

        $reports = $this->restartReports();

        $this->assertCount(1, $reports);
        $this->assertStringStartsWith('restarted=1700000000&', $reports[0]);
        $this->assertStringContainsString($chatId, Str::between($reports[0], 'folders=', '&'));
        $this->assertStringContainsString($processId, Str::after($reports[0], 'alive='));
        $this->assertStringContainsString($segmentId, Str::after($reports[0], 'alive='));

        $this->answerWith();
        $this->look('http://journal.test');
        $this->assertCount(1, $this->restartReports());

        File::put("{$this->folder}/chats/.journal-started", "1700000500\n");

        $this->answerWith();
        $this->look('http://journal.test');
        $this->assertCount(2, $this->restartReports());

        $launcher->signal(SIGKILL);
    }

    public function test_a_report_the_journal_did_not_take_goes_again_at_the_next_look(): void
    {
        File::ensureDirectoryExists("{$this->folder}/chats");

        File::put("{$this->folder}/chats/.journal-started", "1700000000\n");
        File::put("{$this->folder}/machine/curl", "#!/bin/sh\ncat > /dev/null\nexit 7\n");

        File::chmod("{$this->folder}/machine/curl", 0755);

        $this->look('http://journal.test');
        $this->assertFileDoesNotExist("{$this->folder}/chats/.restart-reported");

        $this->answerWith();
        $this->look('http://journal.test');

        $this->assertCount(1, $this->restartReports());
        $this->assertSame("1700000000\n", File::get("{$this->folder}/chats/.restart-reported"));
    }

    /**
     * The reports of what still runs that went to the journal after a start of it.
     *
     * @return list<string>
     */
    private function restartReports(): array
    {
        return File::lines("{$this->folder}/requests")
            ->filter(static fn (string $line): bool => str_starts_with($line, 'restarted='))
            ->values()
            ->all();
    }

    /**
     * Starts a container that goes on by itself, as the agent of the run does.
     */
    private function startContainer(string $runId, string $name): void
    {
        $commands = "{$this->folder}/chats/{$runId}/commands";

        File::ensureDirectoryExists($commands);

        Process::env([
            ...$this->environment,
            'JOURNAL_COMMANDS_FOLDER' => $commands,
        ])
            ->run(['journal-command-executor', (string) Str::ulid(), 'docker', 'run', '-d', $name])
            ->throw();
    }

    /**
     * The names of the containers that run, by the alphabet.
     *
     * @return list<string>
     */
    private function runningContainers(): array
    {
        return collect(File::glob("{$this->folder}/containers/*"))
            ->map(File::get(...))
            ->filter(static fn (string $container): bool => Str::contains($container, 'state=running'))
            ->map(static fn (string $container): string => Str::match('/^name=(.*)$/m', $container))
            ->sort()
            ->values()
            ->all();
    }

    /**
     * What the terminal sent of its containers.
     */
    private function requests(): string
    {
        return File::get("{$this->folder}/requests");
    }

    /**
     * What the stand-in for Docker keeps of its containers.
     */
    private function containers(): string
    {
        return implode('', array_map(File::get(...), File::glob("{$this->folder}/containers/*")));
    }

    /**
     * The line as the journal has an agent run it: a loop gets one id for all of it.
     */
    private function markedLine(string $source): WrappedLine
    {
        $line = $this->app->make(ShellLineReader::class)->read($source);

        return $this->app->make(LineWrapper::class)->wrap($line, marksLine: true);
    }

    /**
     * Has the journal say from now on that these commands are over, and lets the next look go at once.
     */
    private function answerWith(string ...$endedIds): void
    {
        $this->answer(['ended' => $endedIds]);
    }

    /**
     * Has the journal give this answer from now on, and lets the next look go at once.
     *
     * @param  array<string, list<string>>  $lists
     */
    private function answer(array $lists): void
    {
        $answer = json_encode($lists, JSON_THROW_ON_ERROR);

        File::put("{$this->folder}/machine/curl", <<<SH
            #!/bin/sh
            cat > /dev/null
            for word; do
                case "\$word" in
                    run*=* | swept*=* | projects=* | restarted=*) printf '%s\\n' "\$word" >> {$this->folder}/requests ;;
                esac
            done
            printf '%s' '{$answer}'
            SH);

        File::chmod("{$this->folder}/machine/curl", 0755);

        File::delete("{$this->folder}/chats/.commands-checked");
    }

    /**
     * Starts what stands for the journal command of the chat.
     */
    private function openChat(): InvokedProcess
    {
        File::put("{$this->folder}/launcher.sh", "sleep 60\n");

        $launcher = Process::start(['sh', "{$this->folder}/launcher.sh"]);

        $running = json_encode(['pid' => $launcher->id()], JSON_THROW_ON_ERROR);

        File::put("{$this->folder}/chats/one/running.json", $running);

        return $launcher;
    }

    /**
     * Runs the line as a part of a shell line of the chat's agent.
     */
    private function startSegment(string $segmentId, string $line): InvokedProcess
    {
        return Process::env($this->environment)->start(['journal-command-executor', $segmentId, 'sh', '-c', $line]);
    }

    /**
     * Looks at the chats as a waiter does every minute, and asks the journal there which commands are over.
     */
    private function look(string $origin = ''): void
    {
        $script = "{$this->folder}/bundle/end-commands.sh";

        Process::env($this->environment)->run(['sh', $script, '--check', "{$this->folder}/chats", $origin])->throw();
    }
}
