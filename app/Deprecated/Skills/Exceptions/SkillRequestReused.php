<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * @deprecated
 */
final class SkillRequestReused extends RuntimeException implements CodedRefusal, CommandRefusal
{
    public static function for(string $requestId): self
    {
        return new self(
            "The request id {$requestId} was already used for other content; send new content under a new request id.",
        );
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::RequestKeyConflict;
    }
}
