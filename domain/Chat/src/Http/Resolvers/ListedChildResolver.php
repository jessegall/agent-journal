<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Agents\Dtos\Support\AgentSelection;
use App\Agents\Models\Agent;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The parent's listed children, oldest first, with their own listed children counted.
 *
 * @extends AbstractResolver<list<Agent>>
 */
final class ListedChildResolver extends AbstractResolver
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
     * The resolver of the parent's listed children.
     */
    public static function of(string $parentId): self
    {
        $selection = new AgentSelection($parentId);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return list<Agent>
     */
    protected function resolveValue(): array
    {
        return array_values($this->agents->listedChildrenOf($this->page->agentId)->resolve()->all());
    }
}
