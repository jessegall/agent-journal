<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\ApproveShareRequest;

use App\Deprecated\Bus\Attributes\Commands\RequiresRequestKey;
use App\Deprecated\Sharing\Contracts\ShareScopeCommand;
use App\Deprecated\Sharing\SharingCommand;
use App\Deprecated\Sharing\Support\ShareSummary;
use App\Deprecated\Support\Data\RecordIdentity;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The owner approves an agent's proposal from a fresh preview of the same record, for a number of minutes: the
 * proposal becomes the owner's grant, independent of the agent's session from then on.
 *
 * @extends SharingCommand<ShareSummary>
 *
 * @deprecated
 */
#[RequiresRequestKey(retentionDays: 31, refusalDays: 365)]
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
