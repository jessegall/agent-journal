<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

/**
 * A program to launch: its name, its arguments in order, the folder it runs in and the account it runs on.
 */
final readonly class ProgramStart
{
    /**
     * @param  list<string>  $arguments
     * @param  array<string, string>  $environment
     */
    public function __construct(
        public string $program,
        public array $arguments,
        public string $workingDirectory,
        public string $accountId,
        public array $environment = [],
    ) {}
}
