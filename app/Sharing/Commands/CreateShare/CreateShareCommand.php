<?php

declare(strict_types=1);

namespace App\Sharing\Commands\CreateShare;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\Commands\RequiresRequestKey;
use App\Sharing\Policies\SharingPolicy;
use App\Sharing\Support\ShareSummary;
use App\Support\Command;

/**
 * The owner shares a root with the linked records a fresh preview showed, for a number of minutes; the request fills
 * in seven days when the owner names none. It runs once per request key, and answers with the share's id, number and
 * state, never its token.
 *
 * @extends Command<ShareSummary>
 */
#[Authorize(SharingPolicy::class, AccessType::Create)]
#[RequiresRequestKey(retentionDays: 31, refusalDays: 365)]
final readonly class CreateShareCommand extends Command
{
    public function __construct(
        public string $previewId,
        public string $previewDigest,
        public int $minutesUntilExpiry,
        public string $requestKey,
    ) {}
}
