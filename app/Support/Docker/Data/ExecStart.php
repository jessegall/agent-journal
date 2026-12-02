<?php

declare(strict_types=1);

namespace App\Support\Docker\Data;

use App\Support\Docker\Enums\GroupSignal;
use Spatie\LaravelData\Dto;

/**
 * A command to run inside a running container: its arguments, the user it runs as and the folder it starts in.
 */
final class ExecStart extends Dto
{
    /**
     * The fixed start of a watched command: setsid --wait makes it lead a new session and process group and stays its
     * parent, so the exec lasts as long as the command; the shell prints that group's id on a line of its own, then
     * becomes the command, whose words arrive as positional arguments and never pass through a shell.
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
     */
    public function __construct(
        public readonly array $command,
        public readonly string $user,
        public readonly string|null $workingFolder,
    ) {}

    /**
     * The command's words run as the agent, led by the watched start, in the container's working folder.
     *
     * @param  list<string>  $arguments
     */
    public static function watched(array $arguments): self
    {
        return new self([...self::WATCHED_START, ...$arguments], self::CONTAINER_USER, null);
    }

    /**
     * The shell's own kill sends the signal to every process of the group, as the agent; the image ships no kill binary.
     */
    public static function signalGroup(int $group, GroupSignal $signal): self
    {
        return new self(
            ['sh', '-c', 'kill -s "$1" -- "-$2"', 'journal-signal', $signal->value, (string) $group],
            self::CONTAINER_USER,
            null,
        );
    }
}
