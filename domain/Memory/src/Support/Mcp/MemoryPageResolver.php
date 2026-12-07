<?php

declare(strict_types=1);

namespace Domain\Memory\Support\Mcp;

use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use App\Support\Resolver\Scopes\ActorScope;
use App\Support\Resolver\Scopes\PageScope;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Memory\Dtos\MemoryCard;
use Domain\Memory\Dtos\MemoryPage;
use Domain\Memory\Dtos\Support\MemoryPageSelection;
use Domain\Memory\Models\Memory;
use Domain\Memory\Resolvers\MemoryResolver;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * @extends AbstractResolver<MemoryPage>
 */
// ----------[ Scopes ]----------

#[Scoped(Memory::class, [
    new ActorScope('owner'),
    new PredicateScope('byWeightDescendingThenId'),
    new PageScope('page'),
])]
final class MemoryPageResolver extends AbstractResolver
{
    public const int PER_PAGE = 50;

    /**
     * @param  MemoryResolver<LengthAwarePaginator<int, Memory>>  $memories
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::PAGINATOR)]
        private readonly MemoryResolver $memories,

    ) {}

    /**
     * The resolver of this page of the selection's memories.
     */
    public static function of(MemoryPageSelection $selection): self
    {
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    protected function resolveValue(): MemoryPage
    {
        $page = $this->memories->resolve();
        $memories = collect($page->items());
        $cards = [...$memories->map(self::cardOf(...))->values()];

        return new MemoryPage($cards, $page->currentPage(), $page->perPage(), $page->total());
    }

    private static function cardOf(Memory $memory): MemoryCard
    {
        return new MemoryCard($memory->asResource());
    }
}
