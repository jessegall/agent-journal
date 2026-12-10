<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Resolvers\Sharing\ShareResolver;
use App\Deprecated\Sharing\Dtos\Support\RequesterSelection;
use App\Deprecated\Sharing\Models\Share;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The requester's newest share proposals, whatever became of them.
 *
 * @extends AbstractResolver<Collection<int, Share>>
 */
final class ProposedSharesResolver extends AbstractResolver
{
    /**
     * @param  ShareResolver<Collection<int, Share>>  $shares
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private readonly ShareResolver $shares,

        // ----------[ Dependencies ]----------

        private readonly RequesterSelection $page,

    ) {}

    /**
     * The resolver of the requester's proposals.
     */
    public static function by(ActorReference $requester): self
    {
        $selection = new RequesterSelection($requester);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Collection<int, Share>
     */
    protected function resolveValue(): Collection
    {
        return $this->shares->newestProposalsBy($this->page->requester)->resolve();
    }
}
