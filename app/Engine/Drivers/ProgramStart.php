<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

/**
 * A program to launch: its name, its arguments in order and the folder it runs in.
 */
final readonly class ProgramStart
{
    /**
     * @param  list<string>  $arguments
     */
    public function __construct(public string $program, public array $arguments, public string $workingDirectory) {}
}
