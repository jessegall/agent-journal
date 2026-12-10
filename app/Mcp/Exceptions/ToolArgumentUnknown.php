<?php

declare(strict_types=1);

namespace App\Mcp\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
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
