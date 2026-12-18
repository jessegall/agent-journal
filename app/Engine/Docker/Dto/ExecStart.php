<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * A command to run inside a running container: its arguments, the user it runs as and the folder it starts in.
 */
final class ExecStart extends JournalDto
{
    /**
     * @param  list<string>  $command
     * @param  EnvironmentVariableBag  $environment  what the command finds in its environment
     * @param  Option<string>  $user  none for the container's own user, the one the agent works as
     * @param  Option<string>  $workingFolder  none for the container's own working folder
     */
    public function __construct(
        public readonly array $command,
        public readonly EnvironmentVariableBag $environment = new EnvironmentVariableBag(),
        public readonly Option $user = new None(),
        public readonly Option $workingFolder = new None(),
    ) {}

    /**
     * A command run as the container's own user in a folder, with what it finds in its environment.
     *
     * @param  list<string>  $command
     * @param  string  $workingFolder
     * @param  EnvironmentVariableBag  $environment
     * @return self
     */
    public static function inFolder(array $command, string $workingFolder, EnvironmentVariableBag $environment): self
    {
        return new self($command, $environment, workingFolder: new Some($workingFolder));
    }

    /**
     * A command run as the container's own user in the container's own working folder, with what it finds in its
     * environment.
     *
     * @param  list<string>  $command
     * @param  EnvironmentVariableBag  $environment
     * @return self
     */
    public static function inContainerFolder(array $command, EnvironmentVariableBag $environment): self
    {
        return new self($command, $environment);
    }
}
