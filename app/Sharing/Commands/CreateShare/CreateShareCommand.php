<?php

declare(strict_types=1);

namespace App\Sharing\Commands\CreateShare;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\Commands\RequiresRequestKey;
use App\Bus\Attributes\HandledBy;
use App\Sharing\Contracts\ShareScopeCommand;
use App\Sharing\Policies\SharingPolicy;
use App\Sharing\SharingCommand;
use App\Sharing\Support\ShareSummary;
use App\Support\Data\RecordIdentity;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The owner shares a root with the linked records a fresh preview showed, for a number of minutes; the request fills
 * in seven days when the owner names none. It runs once per request key, and answers with the share's id, number and
 * state, never its token.
 *
 * @extends SharingCommand<ShareSummary>
 */
#[HandledBy(CreateShareHandler::class)]
#[RequiresRequestKey(retentionDays: 31, refusalDays: 365)]
#[Authorize(SharingPolicy::class, AccessType::CreateShares)]
final readonly class CreateShareCommand extends SharingCommand implements ShareScopeCommand
{
    public function __construct(
        public string $previewId,
        public string $previewDigest,
        public int $minutesUntilExpiry,
        public string $requestKey,
    ) {}

    /**
     * @return Option<RecordIdentity>
     */
    public function namedShareRoot(): Option
    {
        return None::create();
    }

    /**
     * @return Option<string>
     */
    public function sharePreviewId(): Option
    {
        return new Some($this->previewId);
    }
}
