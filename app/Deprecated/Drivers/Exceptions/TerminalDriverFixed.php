<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Drivers\Contracts\TerminalDriver;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * The journal was asked to change the driver, model or effort of a terminal session, which are chosen in its terminal.
 *
 * @deprecated
 */
final class TerminalDriverFixed extends RuntimeException implements CodedRefusal, CommandRefusal
{
    public static function forDriver(TerminalDriver $driver): self
    {
        return new self("This agent runs {$driver->label()} in a terminal on its host machine; its model and effort are chosen there.");
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Unavailable;
    }
}
