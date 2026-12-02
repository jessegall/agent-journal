<?php

declare(strict_types=1);

namespace App\Docker\Values;

/**
 * A command to run inside a running container: its arguments, the user it runs as and the folder it starts in.
 */
final readonly class ExecStart
{
    /**
     * @param  list<string>  $command
     */
    public function __construct(public array $command, public string $user, public string|null $workingFolder) {}
}
