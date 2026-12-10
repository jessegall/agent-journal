<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\RetryShare;

use App\Deprecated\Bus\Attributes\Commands\RequiresRequestKey;
use App\Deprecated\Sharing\SharingCommand;
use App\Deprecated\Sharing\Support\ShareSummary;

/**
 * The owner asks the gateway to open a pending or failed share again, before its deadline, which stays the same.
 *
 * @extends SharingCommand<ShareSummary>
 *
 * @deprecated
 */
#[RequiresRequestKey(retentionDays: 31, refusalDays: 365)]
final readonly class RetryShareCommand extends SharingCommand
{
    public function __construct(
        public string $shareId,
        public string $requestKey,
    ) {}
}
