<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\Support;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\Actor;
use App\Deprecated\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Deprecated\Resolvers\Sharing\SharePreviewResolver;
use App\Deprecated\Resolvers\Sharing\ShareResolver;
use App\Deprecated\Sharing\Concerns\DiscoversShareScope;
use App\Deprecated\Sharing\Concerns\LocksShareInstallation;
use App\Deprecated\Sharing\Enums\ShareAuditType;
use App\Deprecated\Sharing\Exceptions\ShareQuotaReached;
use App\Deprecated\Sharing\Models\Share;
use App\Deprecated\Sharing\Support\Share\ConsumedPreview;
use App\Deprecated\Sharing\Support\Share\ShareBudget;
use App\Deprecated\Support\Reads\Contracts\ReadMeter;

/**
 * What every share grant shares: the preview consumed once under the locks of the installation, configuration and
 * preview, in that order, the live-share quota, and the members and audit a grant publishes. The handler using it
 * takes a ReadMeter named meter, and what DiscoversShareScope asks for.
 *
 * @property-read ReadMeter $meter
 *
 * @deprecated
 */
trait GrantsShares
{
    use DiscoversShareScope;
    use LocksShareInstallation;

    /**
     * Takes the locks in order and uses the preview once.
     */
    private function consumePreview(Actor $owner, string $previewId, string $digest): ConsumedPreview
    {
        $preview = SharePreviewResolver::one($previewId)->locked()->resolve();
        $configurationId = $preview->share_gateway_configuration_id;

        $this->lockedInstallation();
        $configuration = ShareGatewayConfigurationResolver::one($configurationId)->enabled()->locked()->resolve();
        $candidates = $this->discoverShareScope($preview->root, ShareBudget::forPreview($this->meter));
        $selection = $preview->consumeFor($owner->actorId(), $digest, $candidates, $configuration);

        return new ConsumedPreview($configuration, $preview->root, $selection, $candidates);
    }

    /**
     * Refuses a new grant once the installation holds its most live shares; counted under the installation lock.
     *
     * @throws ShareQuotaReached
     */
    private function assertLiveSlotFree(): void
    {
        if (ShareResolver::liveCount()->resolve() >= Share::LIVE_LIMIT) {
            throw ShareQuotaReached::at(Share::LIVE_LIMIT);
        }
    }

    private function publishShare(Actor $owner, Share $share, ConsumedPreview $consumed, ShareAuditType $type): void
    {
        $share->createShareMembers($consumed);

        $share->createShareAudit($type, ActorReference::of($owner));
    }
}
