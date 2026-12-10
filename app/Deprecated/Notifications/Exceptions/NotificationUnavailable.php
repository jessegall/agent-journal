<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A notification the actor holds no receipt of: missing and someone else's answer alike, so it names nothing.
 *
 * @deprecated
 */
final class NotificationUnavailable extends RuntimeException implements CodedRefusal, CommandRefusal
{
    public static function create(): self
    {
        return new self('This notification is unavailable.');
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::RecordUnavailable;
    }
}
