<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use RuntimeException;
use Throwable;

/**
 * @deprecated
 */
final class MessageMissing extends RuntimeException implements CodedRefusal, CommandRefusal
{
    public static function forId(string $messageId, Throwable|null $previous = null): self
    {
        return new self("Message {$messageId} does not exist.", previous: $previous);
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::RecordUnavailable;
    }
}
