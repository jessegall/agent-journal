<?php

declare(strict_types=1);

namespace Tests\Support\Terminal;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Sleep;

/**
 * Lays out the scripts that end what commands leave running, with a mock of Docker whose containers run real
 * programs, and follows those programs.
 */
trait RunsContainerCommands
{
    use LimitsOrphans;

    /**
     * The files of the bundle and the mock, by where each stands in the folder of a test.
     */
    private const array CONTAINER_FILES = [
        'bundle/lib/end-programs.sh' => 'resources/terminal/lib/end-programs.sh',
        'bundle/lib/end-orphans.sh' => 'resources/terminal/lib/end-orphans.sh',
        'bundle/lib/container-programs.sh' => 'resources/terminal/lib/container-programs.sh',
        'bundle/lib/copies-folder.sh' => 'resources/terminal/lib/copies-folder.sh',
        'bundle/lib/sweep-containers.sh' => 'resources/terminal/lib/sweep-containers.sh',
        'bundle/lib/copy-state.sh' => 'domain/Projects/resources/checkout/lib/copy-state.sh',
        'bundle/lib/sweep-copies.sh' => 'resources/terminal/lib/sweep-copies.sh',
        'bundle/lib/sweep-chats.sh' => 'resources/terminal/lib/sweep-chats.sh',
        'bundle/lib/share-sessions.sh' => 'resources/terminal/lib/share-sessions.sh',
        'bundle/lib/mark-line.sh' => 'resources/terminal/lib/mark-line.sh',
        'bundle/lib/command-times.sh' => 'resources/terminal/lib/command-times.sh',
        'bundle/lib/command-memory.sh' => 'resources/terminal/lib/command-memory.sh',
        'bundle/lib/journal-programs.sh' => 'resources/terminal/lib/journal-programs.sh',
        'bundle/lib/signed-request.sh' => 'resources/terminal/lib/signed-request.sh',
        'bundle/lib/left-ends.sh' => 'resources/terminal/lib/left-ends.sh',
        'bundle/lib/temporary-folder.sh' => 'resources/terminal/lib/temporary-folder.sh',
        'bundle/lib/sweep-temporary.sh' => 'resources/terminal/lib/sweep-temporary.sh',
        'bundle/lib/sign-ins/codex.sh' => 'resources/terminal-drivers/codex/lib/sign-ins/codex.sh',
        'bundle/end-commands.sh' => 'resources/terminal/end-commands.sh',
        'bundle/programs/docker' => 'resources/terminal/programs/docker',
        'bundle/bin/journal-command-executor' => 'app/Drivers/resources/journal-command-executor.sh',
        'machine/docker' => 'tests/Fixtures/Terminals/docker-container.sh',
        'machine/sleep' => 'tests/Fixtures/Terminals/short-sleep.sh',
    ];

    /**
     * Lays out the files in the folder, and gives what a command of the chat finds in its environment.
     *
     * @param  string  $folder
     * @param  string  $chat  the folder of the chat whose commands run
     * @return array<string, string>
     */
    private function containerEnvironmentIn(string $folder, string $chat): array
    {
        foreach (self::CONTAINER_FILES as $name => $source) {
            $path = "{$folder}/{$name}";

            File::ensureDirectoryExists(dirname($path));
            File::copy(base_path($source), $path);
            File::chmod($path, 0755);
        }

        $this->limitOrphansTo("{$folder}/bundle", 'a program no test runs');

        File::ensureDirectoryExists("{$folder}/containers");
        File::ensureDirectoryExists("{$chat}/commands");

        return [
            'PATH' => "{$folder}/bundle/bin:{$folder}/machine:".getenv('PATH'),
            'JOURNAL_BUNDLE' => "{$folder}/bundle",
            'JOURNAL_COMMANDS_FOLDER' => "{$chat}/commands",
            'JOURNAL_ORIGIN_FILE' => "{$folder}/no-origin",
            'JOURNAL_SIGNALS_FILE' => "{$folder}/no-signals",
            'DOCKER_CONTAINERS' => "{$folder}/containers",
            'DOCKER_DOWN' => "{$folder}/docker-down",
            'DOCKER_BLIND' => "{$folder}/docker-blind",
            'DOCKER_PROJECTS' => "{$folder}/docker-projects",
        ];
    }

    /**
     * The running programs with exactly this command line.
     *
     * @param  string  $line
     * @return list<int>
     */
    private function runningCommands(string $line): array
    {
        $found = [];

        foreach (glob('/proc/[0-9]*/cmdline') ?: [] as $file) {
            $words = explode("\0", rtrim((string) @file_get_contents($file), "\0"));

            if (implode(' ', $words) === $line) {
                $found[] = (int) basename(dirname($file));
            }
        }

        return $found;
    }

    /**
     * Waits until this many programs run with exactly this command line, and gives them.
     *
     * @param  string  $line
     * @param  int  $count
     * @return list<int>
     */
    private function awaitCommands(string $line, int $count): array
    {
        while (count($this->runningCommands($line)) !== $count) {
            Sleep::for(20)->milliseconds();
        }

        return $this->runningCommands($line);
    }

    /**
     * Ends every program with exactly this command line at once.
     */
    private function killCommands(string $line): void
    {
        foreach ($this->runningCommands($line) as $commandLine) {
            posix_kill($commandLine, SIGKILL);
        }
    }
}
