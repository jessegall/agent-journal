<?php

declare(strict_types=1);

namespace App\Http\Agents;

use App\Agents\Concerns\RefusesUnusableSessions;
use App\Agents\Exceptions\CredentialRefused;
use App\Agents\Models\AgentSession;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Models\SessionToken;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use App\Support\Resolver\Scopes\PredicateScope;
use PhpOption\Option;

/**
 * @extends AbstractResolver<AgentSession>
 */
// ----------[ Scopes ]----------

#[Scoped(AgentSession::class, new PredicateScope('withSessionTokenDigest', new Bind('digest')))]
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

    ) {}

    /**
     * The resolver of the session this token belongs to.
     */
    public static function of(string $token): self
    {
        $digest = SessionToken::digestOf($token);
        $selection = new SessionCredentialSelection($digest);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @throws CredentialRefused
     */
    protected function resolveValue(): AgentSession
    {
        $found = $this->session->resolve();

        if ($found->isEmpty()) {
            throw CredentialRefused::unknown();
        }

        $session = $found->get();
        $this->assertUsableSession($session);

        return $session;
    }
}
