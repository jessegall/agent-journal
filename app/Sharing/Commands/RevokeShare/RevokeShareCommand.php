<?php

declare(strict_types=1);

namespace App\Sharing\Commands\RevokeShare;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\Commands\RequiresRequestKey;
use App\Bus\Attributes\HandledBy;
use App\Sharing\Policies\SharingPolicy;
use App\Sharing\SharingCommand;
use App\Sharing\Support\ShareSummary;

/**
 * The owner revokes a share or dismisses a proposal: it ends at once in the database, whether or not its gateway is
 * reachable, and revoking it again changes nothing.
 *
 * @extends SharingCommand<ShareSummary>
 */
#[HandledBy(RevokeShareHandler::class)]
#[RequiresRequestKey(retentionDays: 31, refusalDays: 365)]
#[Authorize(SharingPolicy::class, AccessType::EditShares)]
final readonly class RevokeShareCommand extends SharingCommand
{
    public function __construct(
        public string $shareId,
        public string $requestKey,
    ) {}
}
