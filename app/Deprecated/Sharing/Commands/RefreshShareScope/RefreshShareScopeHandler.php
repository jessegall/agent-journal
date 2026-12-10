<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\RefreshShareScope;

use App\Deprecated\Sharing\Commands\Support\GrantsShares;
use App\Deprecated\Sharing\Commands\Support\SharingCommandHandler;
use App\Deprecated\Sharing\Enums\ShareAuditType;
use App\Deprecated\Sharing\Exceptions\ShareRefreshRefused;
use App\Deprecated\Sharing\Models\Share;
use App\Deprecated\Sharing\Support\Share\ShareRecordRegistry;
use App\Deprecated\Sharing\Support\ShareSummary;
use App\Deprecated\Support\Reads\Contracts\ReadMeter;
use App\Deprecated\Sharing\Commands\RefreshShareScope\RefreshShareScopeCommand;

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
