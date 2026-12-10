<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Sharing\Concerns\RendersRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\Sharing\Enums\ShareStatus;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * Only a pending or failed share whose deadline has not passed may try its gateway again.
 *
 * @deprecated
 */
final class ShareRetryRefused extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public static function for(string $shareId, ShareStatus $status): self
    {
        return new self(
            "Share {$shareId} is {$status->value}; only a pending or failed share before its deadline opens again.",
        );
    }

    protected function status(): int
    {
        return 409;
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::StateBlocked;
    }
}
