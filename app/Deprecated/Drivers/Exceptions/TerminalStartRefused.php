<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Drivers\Contracts\AgentDriver;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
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
