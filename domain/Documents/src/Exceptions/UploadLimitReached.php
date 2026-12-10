<?php

declare(strict_types=1);

namespace Domain\Documents\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * @deprecated
 */
final class UploadLimitReached extends RuntimeException implements CodedRefusal, CommandRefusal
{
    public static function forSession(): self
    {
        return new self('This session already has four active uploads.');
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Busy;
    }
}
