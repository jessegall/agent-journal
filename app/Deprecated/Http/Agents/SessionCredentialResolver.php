<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Agents;

use App\Agents\Concerns\RefusesUnusableSessions;
use App\Agents\Exceptions\CredentialRefused;
use App\Agents\Models\AgentSession;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Models\SessionToken;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use PhpOption\Option;
use App\Deprecated\Http\Agents\SessionCredentialSelection;

/**
 * @extends AbstractResolver<AgentSession>
 *
 * @deprecated
 */
final class SessionCredentialResolver extends AbstractResolver
{
    use RefusesUnusableSessions;

    /**
     * @param  AgentSessionResolver<Option<AgentSession>>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private readonly AgentSessionResolver $session,

        // ----------[ Dependencies ]----------

        private readonly SessionCredentialSelection $page,

    ) {}

    /**
     * The resolver of the session this token belongs to.
     */
    public static function of(string $token): self
    {
        $digest = SessionToken::digestOf($token);
        $selection = new SessionCredentialSelection($digest);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @throws CredentialRefused
     */
    protected function resolveValue(): AgentSession
    {
        $found = $this->session->withSessionTokenDigest($this->page->digest)->resolve();

        if ($found->isEmpty()) {
            throw CredentialRefused::unknown();
        }

        $session = $found->get();
        $this->assertUsableSession($session);

        return $session;
    }
}
