<?php

declare(strict_types=1);

namespace App\Agents\Repositories;

use App\Agents\Concerns\RefusesUnusableSessions;
use App\Agents\Exceptions\CredentialRefused;
use App\Agents\Models\AgentSession;
use App\Sessions\SessionTokenService;

/**
 * The one named read that finds a session from a token, before any query scoped to an agent can run.
 */
final readonly class CredentialRepository
{
    use RefusesUnusableSessions;

    public function sessionFor(string $token): AgentSession
    {
        $session = AgentSession::query()->withSessionTokenAndAgent()
            ->withSessionTokenDigest(SessionTokenService::digestOf($token))
            ->first();

        if ($session === null) {
            throw CredentialRefused::unknown();
        }

        $this->assertUsableSession($session);

        return $session;
    }
}
