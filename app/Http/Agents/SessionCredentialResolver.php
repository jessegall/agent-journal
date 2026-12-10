<?php

declare(strict_types=1);

namespace App\Http\Agents;

use App\Agents\Concerns\RefusesUnusableSessions;
use App\Agents\Exceptions\CredentialRefused;
use App\Agents\Models\AgentSession;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Models\SessionToken;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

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
