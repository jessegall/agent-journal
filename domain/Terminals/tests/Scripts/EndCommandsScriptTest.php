<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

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
     * Looks at the chats as a waiter does every minute.
     */
    private function look(): void
    {
        $script = "{$this->folder}/bundle/end-commands.sh";

        Process::env($this->environment)->run(['sh', $script, '--check', "{$this->folder}/chats"])->throw();
    }
}
