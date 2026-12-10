<?php

declare(strict_types=1);

namespace App\Sharing\Commands\RefreshShareScope;

use App\Sharing\Commands\Support\GrantsShares;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Enums\ShareAuditType;
use App\Sharing\Exceptions\ShareRefreshRefused;
use App\Sharing\Models\Share;
use App\Sharing\Support\Share\ShareRecordRegistry;
use App\Sharing\Support\ShareSummary;
use App\Support\Reads\Contracts\ReadMeter;

/**
 * @deprecated
 */
final readonly class RefreshShareScopeHandler extends SharingCommandHandler
{
    use GrantsShares;

    public function __construct(
        private ShareRecordRegistry $shareRecords,
        private ReadMeter $meter,
    ) {}

    /**
     * Replaces a live share's members with the preview's selection at the next scope version; its token, deadline
     * and gateway stay as they are.
     *
     * @throws ShareRefreshRefused when the share is not live or the preview shows another root
     */
    public function handle(RefreshShareScopeCommand $command): ShareSummary
    {
        $owner = $command->actor();
        $shareId = $command->shareId;

        $consumed = $this->consumePreview($owner, $command->previewId, $command->previewDigest);
        $share = Share::ownedForUpdate($shareId);

        if ($this->isNoLongerLive($share)) {
            throw ShareRefreshRefused::notLive($shareId, $share->status);
        }

        if (! $share->root->isSameAs($consumed->root)) {
            throw ShareRefreshRefused::otherRoot($shareId);
        }

        foreach ($share->members as $member) {
            $share->deleteShareMember($member->id);
        }

        $share->advanceScope();
        $this->publishShare($owner, $share, $consumed, ShareAuditType::ScopeRefreshed);

        return $share->summary;
    }

    private function isNoLongerLive(Share $share): bool
    {
        return ! $share->status->isLive() || ! $share->expires_at->isFuture();
    }
}
