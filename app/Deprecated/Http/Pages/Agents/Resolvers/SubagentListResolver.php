<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Agents\Resolvers;

use App\Agents\Dtos\Support\AgentSelection;
use App\Agents\Models\Agent;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The agent's subagents that are not deleted, last worked first, as many as its subagent list shows.
 *
 * @extends AbstractResolver<list<Agent>>
 */
final class SubagentListResolver extends AbstractResolver
{
    /**
     * @param  AgentResolver<Collection<int, Agent>>  $agents
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private readonly AgentResolver $agents,

        // ----------[ Dependencies ]----------

        private readonly AgentSelection $page,

    ) {}

    /**
     * The resolver of the agent's subagent list.
     */
    public static function ofAgent(string $agentId): self
    {
        $selection = new AgentSelection($agentId);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return list<Agent>
     */
    protected function resolveValue(): array
    {
        return array_values($this->agents->subagentListOf($this->page->agentId)->resolve()->all());
    }
}
