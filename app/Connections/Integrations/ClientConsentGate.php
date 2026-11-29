<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\IntegrationAttemptRefused;
use App\Models\Connections\ConnectAttempt;
use App\Models\Connections\ConsentReservation;
use App\Models\Connections\IntegrationApplication;
use App\Models\Connections\IntegrationRevocation;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;

/**
 * Serializes consent and remote cleanup at one OAuth client: a Connect reserves its consent before the browser goes
 * to the provider, and is refused while a cleanup at that client is pending; a cleanup reaches the provider only once
 * every live consent drained, so a delayed deletion never follows a fresh consent.
 */
final readonly class ClientConsentGate
{
    /**
     * Reserves the attempt's consent under the application's lock, or refuses while its client is being cleaned up.
     */
    public function reserve(ActorReference $owner, ConnectAttempt $attempt): void
    {
        IntegrationApplication::findLockedOfOwner($attempt->application_id, $owner);

        if (IntegrationRevocation::hasPendingOfApplication($attempt->application_id)) {
            throw IntegrationAttemptRefused::cleanupPending();
        }

        ConsentReservation::reserve($attempt);
    }

    /**
     * Whether the client's cleanup may reach the provider now: no attempt there can still bring a consent back.
     */
    public function isDrained(string $applicationId, CarbonImmutable $now): bool
    {
        return ! ConsentReservation::hasLiveOf($applicationId, $now);
    }
}
