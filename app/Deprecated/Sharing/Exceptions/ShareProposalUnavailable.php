<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Sharing\Concerns\RendersRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use App\Deprecated\Support\Exceptions\Concerns\ThrowsLater;
use RuntimeException;

/**
 * No open proposal of this id: never made, already approved or dismissed, or expired.
 *
 * @deprecated
 */
final class ShareProposalUnavailable extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    /**
     * @use ThrowsLater<ShareProposalUnavailable>
     */
    use ThrowsLater;

    public static function for(string $shareId): self
    {
        return new self("Share {$shareId} is no open proposal; it was approved, dismissed or has expired.");
    }

    public static function forOtherRoot(string $shareId): self
    {
        return new self("The preview shows another record than proposal {$shareId}; preview the proposed record.");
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
