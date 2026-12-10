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
 * A share whose members may not be replaced: it is not live, or the preview shows another record than its root.
 *
 * @deprecated
 */
final class ShareRefreshRefused extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public static function notLive(string $shareId, ShareStatus $status): self
    {
        return new self("Share {$shareId} is {$status->value} and past changing; share the record again instead.");
    }

    public static function otherRoot(string $shareId): self
    {
        return new self("The preview shows another record than share {$shareId}; preview its own record.");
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
