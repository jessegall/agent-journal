<?php

declare(strict_types=1);

namespace App\Sharing\Commands\RetryShare;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\Commands\RequiresRequestKey;
use App\Bus\Attributes\HandledBy;
use App\Sharing\Policies\SharingPolicy;
use App\Sharing\SharingCommand;
use App\Sharing\Support\ShareSummary;

/**
 * The owner asks the gateway to open a pending or failed share again, before its deadline, which stays the same.
 *
 * @extends SharingCommand<ShareSummary>
 */
#[HandledBy(RetryShareHandler::class)]
#[RequiresRequestKey(retentionDays: 31, refusalDays: 365)]
#[Authorize(SharingPolicy::class, AccessType::EditShares)]
final readonly class RetryShareCommand extends SharingCommand
{
    public function __construct(
        public string $shareId,
        public string $requestKey,
    ) {}
}
