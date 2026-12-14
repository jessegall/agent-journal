<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dtos;

use App\Engine\Data\JournalDto;

/**
 * A command to run inside a running container: its arguments, the user it runs as and the folder it starts in.
 */
final class ExecStart extends JournalDto
{
    /**
     * The container's own user, the one the agent works as.
     */
    private const string CONTAINER_USER = '';

    /**
     * @param  list<string>  $command
     * @param  string  $user
     * @param  string|null  $workingFolder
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
     * @param  string  $workingFolder
     * @param  array<string, string>  $environment
     * @return self
     */
    public static function inFolder(array $command, string $workingFolder, array $environment): self
    {
        return new self($command, self::CONTAINER_USER, $workingFolder, $environment);
    }

    /**
     * A command run as the container's own user in the container's own working folder, with what it finds in its
     * environment.
     *
     * @param  list<string>  $command
     * @param  array<string, string>  $environment
     * @return self
     */
    public static function inContainerFolder(array $command, array $environment): self
    {
        return new self($command, self::CONTAINER_USER, environment: $environment);
    }
}
