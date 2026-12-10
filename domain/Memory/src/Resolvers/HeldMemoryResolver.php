<?php

declare(strict_types=1);

namespace Domain\Memory\Resolvers;

use App\Actors\ActorReference;
use App\Resolvers\Dtos\Support\ActorSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Memory\Models\Memory;
use Illuminate\Support\Collection;

/**
 * The actor's memories, heaviest first.
 *
 * @extends AbstractResolver<Collection<int, Memory>>
 *
 * @deprecated
 */
final class HeldMemoryResolver extends AbstractResolver
{
    /**
     * @param  MemoryResolver<Collection<int, Memory>>  $memories
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private readonly MemoryResolver $memories,

        // ----------[ Dependencies ]----------

        private readonly ActorSelection $page,

    ) {}

    /**
     * The resolver of the actor's memories.
     */
    public static function of(ActorReference $actor): self
    {
        $selection = new ActorSelection($actor);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Collection<int, Memory>
     */
    protected function resolveValue(): Collection
    {
        return $this->memories->ownedBy($this->page->actor)->byWeightDescendingThenId()->resolve();
    }
}
