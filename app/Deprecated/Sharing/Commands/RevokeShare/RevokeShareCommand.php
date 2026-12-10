<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\RevokeShare;

use App\Deprecated\Bus\Attributes\Commands\RequiresRequestKey;
use App\Deprecated\Sharing\SharingCommand;
use App\Deprecated\Sharing\Support\ShareSummary;

/**
 * The owner revokes a share or dismisses a proposal: it ends at once in the database, whether or not its gateway is
 * reachable, and revoking it again changes nothing.
 *
 * @extends SharingCommand<ShareSummary>
 *
 * @deprecated
 */
#[RequiresRequestKey(retentionDays: 31, refusalDays: 365)]
final readonly class RevokeShareCommand extends SharingCommand
{
    public function __construct(
        public string $shareId,
        public string $requestKey,
    ) {}
}
