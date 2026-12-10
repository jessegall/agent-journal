<?php

declare(strict_types=1);

namespace App\Skills\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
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
