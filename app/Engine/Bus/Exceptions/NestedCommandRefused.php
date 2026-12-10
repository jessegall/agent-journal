<?php

declare(strict_types=1);

namespace App\Engine\Bus\Exceptions;

use LogicException;

/**
 * A command was dispatched while another runs; a handler yields its follow-up instead, and the bus sends it after the
 * commit.
 */
final class NestedCommandRefused extends LogicException
{
    /**
     * Refuses a command dispatched while another command runs.
     */
    public static function for(string $command, string $running): self
    {
        return new self("{$command} was dispatched while {$running} runs: yield it, or start it from a listener.");
    }
}
