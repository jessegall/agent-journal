<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\Support;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Deprecated\Sharing\Enums\GatewayOperationType;
use App\Deprecated\Sharing\Enums\ShareAuditType;
use App\Deprecated\Sharing\Models\Share;
use App\Deprecated\Sharing\Models\ShareGatewayOperation;

/**
 * Ends a locked share once, revoked by the owner or expired by the system, for the handlers that end shares: its token
 * can no longer be read back, a close of its gateway endpoint is requested when no demand needs it any more, and the
 * end is audited. A share that already ended is left as it is; the share raises its own ending fact.
 *
 * @deprecated
 */
trait EndsShares
{
    /**
     * Revokes a live share or dismisses a proposal; returns whether anything changed.
     */
    private function revokeShare(Share $share, ActorReference $owner): bool
    {
        $wasLive = $share->status->isLive();

        if (! $share->revoke()) {
            return false;
        }

        $this->auditAndRelease($share, $wasLive, ShareAuditType::Revoked, $owner);

        return true;
    }

    /**
     * Expires a share or a proposal whose deadline passed; returns whether anything changed.
     */
    private function expireShare(Share $share): bool
    {
        $wasLive = $share->status->isLive();

        if (! $share->expire()) {
            return false;
        }

        $this->auditAndRelease($share, $wasLive, ShareAuditType::Expired, ActorReference::system());

        return true;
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
            if ($share->revoke()) {
                $share->createShareAudit(ShareAuditType::Revoked, $owner);
            }
        }
    }

    /**
     * Audits the end of the share, and requests a close of its gateway endpoint when it was live and no other live
     * share needs that endpoint any more.
     */
    private function auditAndRelease(Share $share, bool $wasLive, ShareAuditType $type, ActorReference $actor): void
    {
        $share->createShareAudit($type, $actor);
        $configurationId = $share->share_gateway_configuration_id;

        if ($this->hasNoGatewayToNotify($wasLive, $configurationId)) {
            return;
        }

        $configuration = ShareGatewayConfigurationResolver::one($configurationId)->resolve();

        if (! $configuration->servesLiveShare()) {
            ShareGatewayOperation::create($configuration, GatewayOperationType::Close);
        }
    }

    /**
     * @phpstan-assert-if-false !=null $configurationId
     */
    private function hasNoGatewayToNotify(bool $wasLive, string|null $configurationId = null): bool
    {
        return ! $wasLive || $configurationId === null;
    }
}
