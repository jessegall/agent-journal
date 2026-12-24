<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use App\Engine\Shell\Contracts\LineWrapper;
use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use App\Engine\Shell\Wrapping\Dto\WrappedLine;
use Illuminate\Contracts\Process\InvokedProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\ScriptTest;
use Tests\Support\EngineTestCase;
use Tests\Support\Terminal\RunsContainerCommands;

/**
 * The check of every minute for what commands of terminal chats left running, with real programs on this machine and in
 * the containers of a stand-in for Docker.
 */
#[ScriptTest('resources/terminal/end-commands.sh')]
final class EndCommandsScriptTest extends EngineTestCase
{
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

        $launcher->signal(SIGKILL);
        $launcher->wait();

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

        Process::env([...$this->environment, 'JOURNAL_COMMANDS_FOLDER' => $commands])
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

    public function test_a_copy_stays_until_its_agent_is_gone_for_good_and_its_work_is_on_another_branch(): void
    {
        $this->environment['HOME'] = $this->folder;

        $waiting = $this->copyOf('ada-1');
        $merged = $this->copyOf('bob-2');
        $changed = $this->copyOf('eve-3');
        $unmerged = $this->copyOf('kim-4');
        $detached = $this->copyOf('max-5');

        File::put("{$changed}/notes.txt", 'work');
        $this->gitIn($unmerged, 'commit', '--quiet', '--allow-empty', '--message', 'work');
        $this->gitIn($detached, 'checkout', '--quiet', '--detach');
        $this->gitIn($detached, 'commit', '--quiet', '--allow-empty', '--message', 'work on no branch');

        $this->answerWith();
        $this->look('http://journal.test');

        foreach ([$waiting, $merged, $changed, $unmerged, $detached] as $copy) {
            $this->assertFileExists("{$copy}/vendor/library");
        }

        $this->answerWith('journal/bob-2', 'journal/eve-3', 'journal/kim-4', 'journal/max-5', 'journal/../project');
        $this->look('http://journal.test');

        $this->assertFileExists("{$waiting}/vendor/library");
        $this->assertDirectoryDoesNotExist(dirname($merged));
        $this->assertFileExists("{$changed}/notes.txt");
        $this->assertFileExists("{$unmerged}/vendor/library");
        $this->assertFileExists("{$detached}/vendor/library");

        $this->assertSame(
            ['journal/ada-1', 'journal/eve-3', 'journal/kim-4', 'journal/max-5', 'main'],
            explode("\n", $this->gitIn("{$this->folder}/project", 'branch', '--format=%(refname:short)')),
        );

        $requested = 'copies=journal/ada-1,journal/bob-2,journal/eve-3,journal/kim-4,journal/max-5';
        $this->assertStringContainsString("{$requested}\n", File::get("{$this->folder}/requests"));
    }

    /**
     * Makes the copy of a project an agent has, with a library installed in it that git ignores, and gives its folder.
     */
    private function copyOf(string $agent): string
    {
        $project = "{$this->folder}/project";
        $copy = "{$this->folder}/.local/share/journal/worktrees/journal-{$agent}/project";

        if (! File::isDirectory($project)) {
            File::ensureDirectoryExists($project);
            File::put("{$project}/.gitignore", "/vendor\n");

            $this->gitIn($project, 'init', '--quiet', '--initial-branch', 'main');
            $this->gitIn($project, 'add', '.gitignore');
            $this->gitIn($project, 'commit', '--quiet', '--message', 'start');
        }

        $this->gitIn($project, 'worktree', 'add', '--quiet', '-b', "journal/{$agent}", $copy);

        File::ensureDirectoryExists("{$copy}/vendor");
        File::put("{$copy}/vendor/library", '');

        return $copy;
    }

    /**
     * Runs git in the folder and gives what it prints.
     */
    private function gitIn(string $folder, string ...$words): string
    {
        $author = ['-c', 'user.name=Ada', '-c', 'user.email=ada@example.com'];

        return trim(Process::path($folder)->run(['git', ...$author, ...$words])->throw()->output());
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
        $subagentRunId = (string) Str::ulid();

        $this->startContainer($userAgentRunId, 'one-test-php');
        $this->startContainer($userAgentRunId, 'one-web');
        $this->startContainer($subagentRunId, 'two-web');
        $this->startContainer($subagentRunId, 'two-db');

        $this->startSegment((string) Str::ulid(), "docker exec two-db {$this->commandLine}");
        $this->awaitCommands($this->commandLine, 1);

        $this->answer(['idleTests' => [$userAgentRunId], 'idle' => [$subagentRunId]]);
        $this->look('http://journal.test');

        $this->assertSame(['one-web', 'two-db'], $this->runningContainers());
        $this->assertStringContainsString("run={$userAgentRunId}&stopped=one-test-php&removed=\n", $this->requests());
        $this->assertStringContainsString("run={$subagentRunId}&stopped=two-web&removed=\n", $this->requests());

        $launcher->signal(SIGKILL);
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

    /**
     * Starts a container that goes on by itself, as the agent of the run does.
     */
    private function startContainer(string $runId, string $name): void
    {
        $commands = "{$this->folder}/chats/{$runId}/commands";

        File::ensureDirectoryExists($commands);

        Process::env([...$this->environment, 'JOURNAL_COMMANDS_FOLDER' => $commands])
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
     * What the terminal sent of its containers and copies.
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
        $line = $this->app->make(ShellLineReader::class)->read($source, ShellDialect::Bash);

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
                    run*=* | swept*=* | copies=* | projects=*) printf '%s\\n' "\$word" >> {$this->folder}/requests ;;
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
