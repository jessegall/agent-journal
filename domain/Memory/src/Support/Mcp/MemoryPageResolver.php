<?php

declare(strict_types=1);

namespace Domain\Memory\Support\Mcp;

use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Paged;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Memory\Dtos\MemoryCard;
use Domain\Memory\Dtos\MemoryPage;
use Domain\Memory\Dtos\Support\MemoryPageSelection;
use Domain\Memory\Models\Memory;
use Domain\Memory\Resolvers\MemoryResolver;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * @extends AbstractResolver<MemoryPage>
 *
 * @deprecated
 */
final class MemoryPageResolver extends AbstractResolver
{
    public const int PER_PAGE = 50;

    /**
     * @param  MemoryResolver<LengthAwarePaginator<int, Memory>>  $memories
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Paged]
        private readonly MemoryResolver $memories,

        // ----------[ Dependencies ]----------

        private readonly MemoryPageSelection $page,

    ) {}

    /**
     * The resolver of this page of the selection's memories.
     */
    public static function of(MemoryPageSelection $selection): self
    {
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    protected function resolveValue(): MemoryPage
    {
        $page = $this->memories->ownedBy($this->page->owner)->byWeightDescendingThenId()->resolve();
        $memories = collect($page->items());
        $cards = [...$memories->map(MemoryCard::cardOf(...))->values()];

        return new MemoryPage($cards, $page->currentPage(), $page->perPage(), $page->total());
    }
}
