<?php

declare(strict_types=1);

namespace App\Http\Pages\Agents\Resolvers;

use App\Agents\Dtos\Support\AgentSelection;
use App\Agents\Models\AgentSession;
use App\Agents\Resources\AgentSessionResource;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;
use App\Resolvers\Agents\AgentSessionResolver;

/**
 * The resource of the agent's newest running session; none when it runs none.
 *
 * @extends AbstractResolver<Option<AgentSessionResource>>
 */
final class NewestRunningSessionResolver extends AbstractResolver
{
    /**
     * @param  AgentSessionResolver<Option<AgentSession>>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(AgentSessionResolver::RUNNING_FOR), Scoped(AgentSessionResolver::NEWEST_FIRST)]
        private readonly AgentSessionResolver $session,

    ) {}

    /**
     * The resolver of the agent's newest running session.
     */
    public static function of(string $agentId): self
    {
        $selection = new AgentSelection($agentId);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<AgentSessionResource>
     */
    protected function resolveValue(): Option
    {
        return $this->session->resolve()->map(self::resourceOf(...));
    }

    private static function resourceOf(AgentSession $session): AgentSessionResource
    {
        return $session->asResource();
    }
}
