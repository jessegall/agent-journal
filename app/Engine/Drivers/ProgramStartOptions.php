<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use PhpOption\Option;

/**
 * A program to start: its name, its arguments in order, the folder it runs in and the account it runs on.
 */
final readonly class ProgramStartOptions
{
    /**
     * @param  list<string>  $arguments
     * @param  array<string, string>  $environment
     * @param  Option<string>  $accountId  the account whose login the program runs with; none for none
     */
    public function __construct(
        public string $actorId,
        public string $program,
        public array $arguments,
        public string $workingFolder,
        public Option $accountId,
        public array $environment = [],
    ) {}
}
