<?php

declare(strict_types=1);

namespace App\Http\Agents;

use App\Agents\Concerns\RefusesUnusableSessions;
use App\Agents\Exceptions\CredentialRefused;
use App\Agents\Models\AgentSession;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\SessionTokenService;
use App\Support\Resolver\Attributes\Resolver;

/**
 * The one named read that finds a session from a token, before any query scoped to an agent can run.
 */
final readonly class CredentialRepository
{
    use RefusesUnusableSessions;

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private AgentSessionResolver $session,

    ) {}

    public function sessionFor(string $token): AgentSession
    {
        $digest = SessionTokenService::digestOf($token);
        $unknown = CredentialRefused::unknown();
        $session = $this->session->withTokenDigest($digest)->refusing($unknown)->one()->resolve();

        $this->assertUsableSession($session);

        return $session;
    }
}
