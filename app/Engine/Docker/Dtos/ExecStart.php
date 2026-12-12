<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dtos;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Enums\GroupSignal;

/**
 * A command to run inside a running container: its arguments, the user it runs as and the folder it starts in.
 */
final class ExecStart extends JournalDto
{
    /**
     * The fixed start of a watched command: it runs the command in a process group of its own, prints that group's id
     * first, and passes the command's words as arguments so no shell reads them.
     */
    private const array WATCHED_START = [
        'setsid',
        '--wait',
        'sh',
        '-c',
        'printf "%s\n" "$$"; exec "$@"',
        'journal-watched',
    ];

    /**
     * The container's own user, the one the agent works as.
     */
    private const string CONTAINER_USER = '';

    /**
     * @param  list<string>  $command
     * @param  array<string, string>  $environment  what the command finds in its environment
     */
    public function __construct(
        public readonly array $command,
        public readonly string $user,
        public readonly string|null $workingFolder = null,
        public readonly array $environment = [],
    ) {}

    /**
     * A command run as the container's own user in a folder, with what it finds in its environment.
     *
     * @param  list<string>  $command
     * @param  array<string, string>  $environment
     * @return self
     */
    public static function inFolder(array $command, string $workingFolder, array $environment): self
    {
        return new self($command, self::CONTAINER_USER, $workingFolder, $environment);
    }

    /**
     * The command's words run as the agent, led by the watched start, in the container's working folder.
     *
     * @param  list<string>  $arguments
     * @return self
     */
    public static function watched(array $arguments): self
    {
        return new self([...self::WATCHED_START, ...$arguments], self::CONTAINER_USER);
    }

    /**
     * The shell's own kill sends the signal to every process of the group, as the agent; the image ships no kill binary.
     */
    public static function signalGroup(int $group, GroupSignal $signal): self
    {
        return new self(
            ['sh', '-c', 'kill -s "$1" -- "-$2"', 'journal-signal', $signal->value, (string) $group],
            self::CONTAINER_USER,
        );
    }
}
