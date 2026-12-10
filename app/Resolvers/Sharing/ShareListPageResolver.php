<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Resolvers\Dtos\Support\ShareFilterSelection;
use App\Sharing\Models\Share;
use App\Sharing\Support\ShareListSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * One page of the shares the list filters keep, newest first, with one more than the page shows when more follow.
 *
 * @extends AbstractResolver<Collection<int, Share>>
 *
 * @deprecated
 */
final class ShareListPageResolver extends AbstractResolver
{
    /**
     * @param  ShareResolver<Collection<int, Share>>  $shares
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private readonly ShareResolver $shares,

        // ----------[ Dependencies ]----------

        private readonly ShareFilterSelection $page,

    ) {}

    /**
     * The resolver of the page these filters keep.
     */
    public static function filteredBy(ShareListSelection $filters): self
    {
        $selection = new ShareFilterSelection($filters);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Collection<int, Share>
     */
    protected function resolveValue(): Collection
    {
        return $this->shares->listPage($this->page->filters)->resolve()->values();
    }
}
