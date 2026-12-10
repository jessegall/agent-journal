<?php

declare(strict_types=1);

namespace App\Sharing\Commands\Support;

use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Resolvers\Sharing\SharePreviewResolver;
use App\Resolvers\Sharing\ShareResolver;
use App\Sharing\Concerns\DiscoversShareScope;
use App\Sharing\Concerns\LocksShareInstallation;
use App\Sharing\Enums\ShareAuditType;
use App\Sharing\Exceptions\ShareQuotaReached;
use App\Sharing\Models\Share;
use App\Sharing\Support\Share\ConsumedPreview;
use App\Sharing\Support\Share\ShareBudget;
use App\Support\Reads\Contracts\ReadMeter;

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
