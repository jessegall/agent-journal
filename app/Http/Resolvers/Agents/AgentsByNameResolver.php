<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Agents;

use App\Agents\Models\Agent;
use App\Records\Dtos\Support\RecordPageSelection;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Paged;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use App\Support\Resolver\Scopes\PageScope;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * The agents by name, at most this many.
 *
 * @extends AbstractResolver<Collection<int, Agent>>
 */
final class AgentsByNameResolver extends AbstractResolver
{
    /**
     * @param  AgentResolver<LengthAwarePaginator<int, Agent>>  $agents
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Paged, Scoped(AgentResolver::BY_NAME, new PageScope('page'))]
        private readonly AgentResolver $agents,

    ) {}

    /**
     * The resolver of the first agents by name, at most the limit.
     */
    public static function first(int $limit): self
    {
        $page = new RecordPage(1, $limit);
        $selection = new RecordPageSelection($page);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Collection<int, Agent>
     */
    protected function resolveValue(): Collection
    {
        $page = $this->agents->resolve();

        return collect($page->items());
    }
}
