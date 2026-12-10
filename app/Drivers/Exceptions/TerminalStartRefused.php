<?php

declare(strict_types=1);

namespace App\Drivers\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Drivers\Contracts\AgentDriver;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * The journal was asked to start an agent of a terminal driver, whose sessions start only in their own terminal.
 *
 * @deprecated
 */
final class TerminalStartRefused extends RuntimeException implements CodedRefusal, CommandRefusal
{
    public static function forDriver(AgentDriver $driver): self
    {
        return new self("A {$driver->label()} terminal agent starts only in a terminal on its host machine, never from the journal.");
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Unavailable;
    }
}
