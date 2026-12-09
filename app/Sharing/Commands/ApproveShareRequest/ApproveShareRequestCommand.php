<?php

declare(strict_types=1);

namespace App\Sharing\Commands\ApproveShareRequest;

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
 * The owner approves an agent's proposal from a fresh preview of the same record, for a number of minutes: the
 * proposal becomes the owner's grant, independent of the agent's session from then on.
 *
 * @extends SharingCommand<ShareSummary>
 */
#[HandledBy(ApproveShareRequestHandler::class)]
#[RequiresRequestKey(retentionDays: 31, refusalDays: 365)]
#[Authorize(SharingPolicy::class, AccessType::EditShares)]
final readonly class ApproveShareRequestCommand extends SharingCommand implements ShareScopeCommand
{
    public function __construct(
        public string $shareId,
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
