<?php

declare(strict_types=1);

namespace App\Sharing\Support;

use App\Actors\ActorReference;
use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Resolvers\Sharing\ShareResolver;
use App\Sharing\Enums\GatewayOperationType;
use App\Sharing\Enums\ShareAuditType;
use App\Sharing\Enums\ShareStatus;
use App\Sharing\Models\Share;
use App\Sharing\Models\ShareGatewayOperation;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Ends a locked share once, revoked by the owner or expired by the system: its token can no longer be read back, a
 * close of its gateway endpoint is requested when no demand of any kind needs it any more, and the end is audited. A share that
 * already ended is left as it is; the share raises its own ending fact.
 */
final readonly class ShareEnding
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ShareResolver $share,

    ) {}

    /**
     * Revokes a live share or dismisses a proposal; returns whether anything changed.
     */
    public function revoke(Share $share, ActorReference $owner): bool
    {
        return $this->endAndRelease($share, ShareStatus::Revoked, ShareAuditType::Revoked, $owner);
    }

    /**
     * Expires a share or a proposal whose deadline passed; returns whether anything changed.
     */
    public function expire(Share $share): bool
    {
        return $this->endAndRelease($share, ShareStatus::Expired, ShareAuditType::Expired, ActorReference::system());
    }

    /**
     * Revokes every share of the configuration's gateway, all before any close is requested; the caller closes the
     * gateway once they have ended.
     *
     * @param  list<Share>  $shares  locked, by id
     */
    public function revokeAll(array $shares, ActorReference $owner): void
    {
        foreach ($shares as $share) {
            $this->end($share, ShareStatus::Revoked, ShareAuditType::Revoked, $owner);
        }
    }

    private function endAndRelease(
        Share $share,
        ShareStatus $terminal,
        ShareAuditType $type,
        ActorReference $actor,
    ): bool {
        $wasLive = $share->status->isLive();

        if (! $this->end($share, $terminal, $type, $actor)) {
            return false;
        }

        $configurationId = $share->share_gateway_configuration_id;

        if ($this->hasLastLiveShareEnded($wasLive, $configurationId)) {
            $configuration = ShareGatewayConfigurationResolver::one($share->share_gateway_configuration_id)->resolve();
            ShareGatewayOperation::create($configuration, GatewayOperationType::Close);
        }

        return true;
    }

    private function end(Share $share, ShareStatus $terminal, ShareAuditType $type, ActorReference $actor): bool
    {
        if (! $share->end($terminal)) {
            return false;
        }

        $share->createShareAudit($type, $actor);

        return true;
    }

    /** @phpstan-assert-if-true !=null $configurationId */
    private function hasLastLiveShareEnded(bool $wasLive, string|null $configurationId = null): bool
    {
        return $wasLive && $configurationId !== null && ! $this->share->hasAnyLiveOn($configurationId)->resolve();
    }
}
