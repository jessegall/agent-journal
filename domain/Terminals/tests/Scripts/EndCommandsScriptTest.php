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
use Tests\Support\Terminal\RunsContainerPrograms;

/**
 * The check of every minute for what commands of terminal chats left running, with real programs on this machine and in
 * the containers of a stand-in for Docker.
 */
#[ScriptTest('resources/terminal/end-commands.sh')]
final class EndCommandsScriptTest extends EngineTestCase
{
    use RunsContainerPrograms;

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
    private string $program;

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
        $this->program = "sleep {$seconds}";

        $this->beforeApplicationDestroyed(function (): void {
            $this->killPrograms($this->program);
            $this->killPrograms("{$this->program}0");

            File::deleteDirectory($this->folder);
        });
    }

    public function test_only_what_ended_commands_left_ends_while_the_chat_runs(): void
    {
        $launcher = $this->openChat();
        $endedId = (string) Str::ulid();

        $this->startPart($endedId, "setsid {$this->program} & docker exec app sh -c '{$this->program} &'")->wait();
        $running = $this->startPart((string) Str::ulid(), "docker exec app {$this->program}0");

        // A program with the mark of a command that is none of this chat's.
        Process::env(['JOURNAL_SEGMENT' => (string) Str::ulid()])->start("exec {$this->program}0");

        $this->awaitPrograms($this->program, 2);
        $this->awaitPrograms("{$this->program}0", 2);

        $this->check();

        $this->assertSame([], $this->programsOf($this->program));
        $this->assertCount(2, $this->programsOf("{$this->program}0"));
        $this->assertTrue($running->running());
        $this->assertSame([], File::glob("{$this->folder}/chats/one/commands/{$endedId}*"));

        $launcher->signal(SIGKILL);
    }

    public function test_every_command_ends_of_a_chat_whose_journal_command_was_killed(): void
    {
        $launcher = $this->openChat();
        $command = $this->startPart((string) Str::ulid(), "docker exec app {$this->program}");

        $this->awaitPrograms($this->program, 1);

        $launcher->signal(SIGKILL);
        $launcher->wait();

        $this->check();

        $this->assertFalse($command->running());
        $this->assertSame([], $this->programsOf($this->program));
        $this->assertDirectoryDoesNotExist("{$this->folder}/chats/one/commands");
    }

    public function test_the_chats_are_looked_at_once_a_minute_whoever_asks(): void
    {
        $launcher = $this->openChat();

        $this->check();

        $this->startPart((string) Str::ulid(), "setsid {$this->program} &")->wait();
        $this->awaitPrograms($this->program, 1);

        $this->check();
        $this->assertCount(1, $this->programsOf($this->program));

        touch("{$this->folder}/chats/.commands-checked", time() - 120);
        $this->check();
        $this->assertSame([], $this->programsOf($this->program));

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
    private function startPart(string $partId, string $line): InvokedProcess
    {
        return Process::env($this->environment)->start(['journal-command-executor', $partId, 'sh', '-c', $line]);
    }

    /**
     * Looks at the chats as a waiter does every minute.
     */
    private function check(): void
    {
        $script = "{$this->folder}/bundle/end-commands.sh";

        Process::env($this->environment)->run(['sh', $script, '--check', "{$this->folder}/chats"])->throw();
    }
}
