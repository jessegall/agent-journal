<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Attributes\Listeners\InCommandTransaction;
use App\Contracts\Events\Listener;
use App\Events\Connections\ProjectBindingRevoked;
use App\Models\Projects\BindingRuntimeLease;
use App\Models\Projects\PlacementGrant;
use Carbon\CarbonImmutable;

/**
 * A revoked folder keeps no session on it: its leases and its agents' placements on it end in the same transaction.
 */
#[InCommandTransaction]
final readonly class RevokeBindingPlacements implements Listener
{
    public function handle(ProjectBindingRevoked $revoked): void
    {
        $at = CarbonImmutable::instance($revoked->occurredAt);

        foreach (BindingRuntimeLease::findUnrevokedOn($revoked->bindingId) as $lease) {
            $lease->revoke($at);
        }

        foreach (PlacementGrant::findUnrevokedOnBinding($revoked->bindingId) as $grant) {
            $grant->revoke($at);
        }
    }
}
