<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Sharing;

use App\Deprecated\Resolvers\Dtos\Support\ShareFilterSelection;
use App\Deprecated\Sharing\Models\Share;
use App\Deprecated\Sharing\Support\ShareListSelection;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;
use App\Deprecated\Resolvers\Sharing\ShareResolver;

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
