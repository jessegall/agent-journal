<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Agents\Dtos\Support\AgentSelection;
use App\Agents\Models\Agent;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;
use App\Resolvers\Agents\AgentResolver;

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

        #[Many, Scoped(AgentResolver::LISTED_CHILDREN_OF)]
        private readonly AgentResolver $agents,

    ) {}

    /**
     * The resolver of the parent's listed children.
     */
    public static function of(string $parentId): self
    {
        $selection = new AgentSelection($parentId);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return list<Agent>
     */
    protected function resolveValue(): array
    {
        return array_values($this->agents->resolve()->all());
    }
}
