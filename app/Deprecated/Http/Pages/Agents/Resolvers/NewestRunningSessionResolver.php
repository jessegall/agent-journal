<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Agents\Resolvers;

use App\Agents\Dtos\Support\AgentSelection;
use App\Agents\Models\AgentSession;
use App\Agents\Resources\AgentSessionResource;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use PhpOption\Option;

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

        #[Optional]
        private readonly AgentSessionResolver $session,

        // ----------[ Dependencies ]----------

        private readonly AgentSelection $page,

    ) {}

    /**
     * The resolver of the agent's newest running session.
     */
    public static function of(string $agentId): self
    {
        $selection = new AgentSelection($agentId);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Option<AgentSessionResource>
     */
    protected function resolveValue(): Option
    {
        return $this->session->runningFor($this->page->agentId)->newestFirst()->resolve()->map(self::resourceOf(...));
    }

    private static function resourceOf(AgentSession $session): AgentSessionResource
    {
        return $session->asResource();
    }
}
