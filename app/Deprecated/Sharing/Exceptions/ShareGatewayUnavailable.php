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
 * No usable gateway configuration stands behind a share: the one named is missing or disabled, or no default is set.
 *
 * @deprecated
 */
final class ShareGatewayUnavailable extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    /**
     * @use ThrowsLater<ShareGatewayUnavailable>
     */
    use ThrowsLater;

    public static function forConfiguration(string $configurationId): self
    {
        return new self("Gateway configuration {$configurationId} does not exist or is disabled.");
    }

    public static function noDefault(): self
    {
        return new self('No default gateway is configured; configure a gateway before sharing.');
    }

    public static function forProposal(string $shareId): self
    {
        return new self("Share {$shareId} is a proposal and has no gateway until the owner approves it.");
    }

    protected function status(): int
    {
        return 422;
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Unavailable;
    }
}
