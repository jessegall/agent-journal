<?php

declare(strict_types=1);

namespace App\Sharing\Commands\Support;

use App\Actors\ActorReference;
use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Sharing\Enums\GatewayOperationType;
use App\Sharing\Enums\ShareAuditType;
use App\Sharing\Enums\ShareStatus;
use App\Sharing\Models\Share;
use App\Sharing\Models\ShareGatewayOperation;

/**
 * Ends a locked share once, revoked by the owner or expired by the system, for the handlers that end shares: its token
 * can no longer be read back, a close of its gateway endpoint is requested when no demand needs it any more, and the
 * end is audited. A share that already ended is left as it is; the share raises its own ending fact.
 */
trait EndsShares
{
    /**
     * Revokes a live share or dismisses a proposal; returns whether anything changed.
     */
    private function revokeShare(Share $share, ActorReference $owner): bool
    {
        return $this->endShareAndRelease($share, ShareStatus::Revoked, ShareAuditType::Revoked, $owner);
    }

    /**
     * Expires a share or a proposal whose deadline passed; returns whether anything changed.
     */
    private function expireShare(Share $share): bool
    {
        return $this->endShareAndRelease(
            $share,
            ShareStatus::Expired,
            ShareAuditType::Expired,
            ActorReference::system(),
        );
    }

    /**
     * Revokes every share of the configuration's gateway, all before any close is requested; the caller closes the
     * gateway once they have ended.
     *
     * @param  list<Share>  $shares  locked, by id
     */
    private function revokeShares(array $shares, ActorReference $owner): void
    {
        foreach ($shares as $share) {
            $this->endShare($share, ShareStatus::Revoked, ShareAuditType::Revoked, $owner);
        }
    }

    private function endShareAndRelease(
        Share $share,
        ShareStatus $terminal,
        ShareAuditType $type,
        ActorReference $actor,
    ): bool {
        $wasLive = $share->status->isLive();

        if (! $this->endShare($share, $terminal, $type, $actor)) {
            return false;
        }

        $configurationId = $share->share_gateway_configuration_id;

        if ($this->hasNoGatewayToNotify($wasLive, $configurationId)) {
            return true;
        }

        $configuration = ShareGatewayConfigurationResolver::one($configurationId)->resolve();

        if (! $configuration->servesLiveShare()) {
            ShareGatewayOperation::create($configuration, GatewayOperationType::Close);
        }

        return true;
    }

    private function endShare(Share $share, ShareStatus $terminal, ShareAuditType $type, ActorReference $actor): bool
    {
        if (! $share->end($terminal)) {
            return false;
        }

        $share->createShareAudit($type, $actor);

        return true;
    }

    /**
     * @phpstan-assert-if-false !=null $configurationId
     */
    private function hasNoGatewayToNotify(bool $wasLive, string|null $configurationId = null): bool
    {
        return ! $wasLive || $configurationId === null;
    }
}
