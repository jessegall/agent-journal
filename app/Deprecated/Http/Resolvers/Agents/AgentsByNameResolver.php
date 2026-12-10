<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers\Agents;

use App\Agents\Models\Agent;
use App\Deprecated\Records\Dtos\Support\RecordPageSelection;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Paged;
use App\Deprecated\Support\Resolver\RecordPage;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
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

        #[Paged]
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
        $page = $this->agents->byName()->resolve();

        return collect($page->items());
    }
}
