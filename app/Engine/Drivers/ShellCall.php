<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

/**
 * A shell command a program runs through its shell tool: the provider's id of the tool call, the command line and what
 * it printed, empty before it ran.
 */
final readonly class ShellCall
{
    public function __construct(public string $toolCallId, public string $command, public string $output) {}
}
