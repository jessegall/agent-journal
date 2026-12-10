<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use RuntimeException;
use Throwable;

/**
 * A tool argument that is missing or not of the type its tool reads.
 *
 * @deprecated
 */
final class ToolArgumentInvalid extends RuntimeException implements CodedRefusal, CommandRefusal
{
    /**
     * The argument and what it must be, with the failure that read it when there was one.
     */
    public static function for(string $argument, string $expected, Throwable|null $cause = null): self
    {
        return new self("The argument {$argument} must be {$expected}.", 0, $cause);
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::InvalidInput;
    }
}
