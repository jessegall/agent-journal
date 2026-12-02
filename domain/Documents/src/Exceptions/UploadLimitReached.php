<?php

declare(strict_types=1);

namespace Domain\Documents\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Engine\Enums\RefusalCode;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use RuntimeException;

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
