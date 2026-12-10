<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A tool call with an argument its tool does not declare.
 *
 * @deprecated
 */
final class ToolArgumentUnknown extends RuntimeException implements CodedRefusal, CommandRefusal
{
    public static function for(string $tool, string $argument): self
    {
        return new self("The tool {$tool} takes no argument {$argument}.");
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::InvalidInput;
    }
}
