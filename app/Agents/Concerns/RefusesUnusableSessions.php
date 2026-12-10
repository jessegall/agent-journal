<?php

declare(strict_types=1);

namespace App\Agents\Concerns;

use App\Agents\Exceptions\CredentialRefused;
use App\Agents\Models\AgentSession;

/**
 * Refuses a session that may no longer act: no credential, a revoked one, an ended session, a session another
 * runtime of its agent replaced, or a retired agent.
 *
 * @deprecated
 */
trait RefusesUnusableSessions
{
    /**
     * @throws CredentialRefused
     */
    private function assertUsableSession(AgentSession $session): void
    {
        if ($session->sessionToken === null) {
            throw CredentialRefused::unknown();
        }

        if ($session->sessionToken->isRevoked()) {
            throw CredentialRefused::revoked();
        }

        if (! $session->isActive()) {
            throw CredentialRefused::sessionEnded();
        }

        if (! $session->agent->isCurrentRuntime($session)) {
            throw CredentialRefused::replaced();
        }

        if ($session->agent->isRetired()) {
            throw CredentialRefused::agentRetired();
        }
    }
}
