<?php

declare(strict_types=1);

namespace App\Sharing\Support\Share;

use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Resolvers\Sharing\SharePreviewResolver;
use App\Resolvers\Sharing\ShareResolver;
use App\Sharing\Concerns\LocksShareInstallation;
use App\Sharing\Enums\GatewayOperationType;
use App\Sharing\Enums\ShareAuditType;
use App\Sharing\Exceptions\ShareProposalUnavailable;
use App\Sharing\Exceptions\ShareQuotaReached;
use App\Sharing\Exceptions\ShareRefreshRefused;
use App\Sharing\Models\Share;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Models\ShareGatewayOperation;
use App\Support\Reads\Contracts\ReadMeter;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;

/**
 * The owner's grants: a new share, an agent's proposal approved, or a live share's members replaced, each from a fresh
 * preview it consumes under the locks of the installation, configuration and preview, in that order. A new grant also
 * writes a token and an open request for its gateway.
 */
final readonly class ShareGrantWriter
{
    use LocksShareInstallation;

    /**
     * @param  ShareGatewayConfigurationResolver<ShareGatewayConfiguration>  $configuration
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ShareResolver $share,

        #[Lock]
        private ShareGatewayConfigurationResolver $configuration,

        // ----------[ Dependencies ]----------

        private ShareScopeDiscovery $scope,
        private ReadMeter $meter,
        private ShareRecordRegistry $shareable,

    ) {}

    public function create(Actor $owner, string $previewId, string $previewDigest, ShareDuration $duration): Share
    {
        $consumed = $this->consume($owner, $previewId, $previewDigest);
        $this->assertLiveSlotFree();

        $rootOwner = $this->shareable->ownerOf($consumed->root);
        $expiresAt = $duration->deadlineFrom(CarbonImmutable::now());

        $share = Share::create(
            $consumed->root,
            $rootOwner,
            $expiresAt,
            new ShareGrant(
                $owner->actorId(),
                $consumed->configuration->id,
                $consumed->configuration->configuration_version,
                ShareToken::generate(),
            ),
        );

        ShareGatewayOperation::create($consumed->configuration, GatewayOperationType::Open);

        $this->publish($owner, $share, $consumed, ShareAuditType::Created);

        return $share;
    }

    /**
     * @throws ShareProposalUnavailable when the proposal is not open or the preview shows another root
     */
    public function approve(
        Actor $owner,
        string $proposalId,
        string $previewId,
        string $previewDigest,
        ShareDuration $duration,
    ): Share {
        $consumed = $this->consume($owner, $previewId, $previewDigest);
        $this->assertLiveSlotFree();
        $proposal = $this->share->proposedWithId($proposalId)->locked()->one()->resolve();

        if (! $proposal->root->isSameAs($consumed->root)) {
            throw ShareProposalUnavailable::forOtherRoot($proposalId);
        }

        $this->finishApproval($proposal, $owner, $consumed, $duration);

        return $proposal;
    }

    /**
     * Replaces a live share's members with the preview's selection at the next scope version; its token, deadline
     * and gateway stay as they are.
     *
     * @throws ShareRefreshRefused when the share is not live or the preview shows another root
     */
    public function refresh(Actor $owner, string $shareId, string $previewId, string $previewDigest): Share
    {
        $consumed = $this->consume($owner, $previewId, $previewDigest);
        $share = Share::ownedForUpdate($shareId);

        if ($this->hasEnded($share)) {
            throw ShareRefreshRefused::notLive($shareId, $share->status);
        }

        if (! $share->root->isSameAs($consumed->root)) {
            throw ShareRefreshRefused::otherRoot($shareId);
        }

        $this->replaceScope($owner, $share, $consumed);

        return $share;
    }

    /**
     * Takes the locks in order and uses the preview once.
     */
    private function consume(Actor $owner, string $previewId, string $previewDigest): ConsumedPreview
    {
        $preview = SharePreviewResolver::one($previewId)->locked()->resolve();
        $configurationId = $preview->share_gateway_configuration_id;

        $this->lockedInstallation();
        $configuration = $this->configuration->enabledWithId($configurationId)->locked()->one()->resolve();
        $candidates = $this->scope->discover($preview->root, ShareBudget::forPreview($this->meter));
        $selection = $preview->consumeFor($owner->actorId(), $previewDigest, $candidates, $configuration);

        return new ConsumedPreview($configuration, $preview->root, $selection, $candidates);
    }

    /**
     * Refuses a new grant once the installation holds its most live shares; counted under the installation lock.
     *
     * @throws ShareQuotaReached
     */
    private function assertLiveSlotFree(): void
    {
        if ($this->share->liveCount()->resolve() >= Share::LIVE_LIMIT) {
            throw ShareQuotaReached::at(Share::LIVE_LIMIT);
        }
    }

    private function publish(Actor $owner, Share $share, ConsumedPreview $consumed, ShareAuditType $type): void
    {
        $share->createShareMembers($consumed);

        $share->createShareAudit($type, ActorReference::of($owner));
    }

    /**
     * Removes every member of the share, of every scope version, before a refreshed scope replaces them.
     */
    private function forgetAllOf(Share $share): void
    {
        foreach ($share->members as $member) {
            $share->deleteShareMember($member->id);
        }
    }

    private function attachGrant(Share $proposal, Actor $owner, ConsumedPreview $consumed, ShareDuration $duration): void
    {
        $actorId = $owner->actorId();
        $generate = ShareToken::generate();
        $deadlineFrom = $duration->deadlineFrom(CarbonImmutable::now());

        $proposal->approveAs(
            $actorId,
            $consumed->configuration,
            $generate,
            $deadlineFrom,
        );
    }

    private function finishApproval(Share $proposal, Actor $owner, ConsumedPreview $consumed, ShareDuration $duration): void
    {
        $this->attachGrant($proposal, $owner, $consumed, $duration);

        ShareGatewayOperation::create($consumed->configuration, GatewayOperationType::Open);

        $this->publish($owner, $proposal, $consumed, ShareAuditType::Approved);
    }

    private function replaceScope(Actor $owner, Share $share, ConsumedPreview $consumed): void
    {
        $this->forgetAllOf($share);
        $share->advanceScope();

        $this->publish($owner, $share, $consumed, ShareAuditType::ScopeRefreshed);
    }

    private function hasEnded(Share $share): bool
    {
        return ! $share->status->isLive() || ! $share->expires_at->isFuture();
    }
}
