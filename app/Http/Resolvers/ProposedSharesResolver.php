<?php

declare(strict_types=1);

namespace App\Http\Resolvers;

use App\Actors\ActorReference;
use App\Resolvers\Sharing\ShareResolver;
use App\Sharing\Dtos\Support\RequesterSelection;
use App\Sharing\Models\Share;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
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
