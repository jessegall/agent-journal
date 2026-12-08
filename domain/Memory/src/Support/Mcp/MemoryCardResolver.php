<?php

declare(strict_types=1);

namespace Domain\Memory\Support\Mcp;

use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use App\Support\Resolver\Scopes\ActorScope;
use App\Support\Resolver\Scopes\IdScope;
use Domain\Memory\Dtos\MemoryCard;
use Domain\Memory\Dtos\Support\MemoryCardSelection;
use Domain\Memory\Models\Memory;
use Domain\Memory\Resolvers\MemoryResolver;

/**
 * @extends AbstractResolver<MemoryCard>
 */
// ----------[ Scopes ]----------

#[Scoped(Memory::class, new ActorScope('owner'))]
final class MemoryCardResolver extends AbstractResolver
{
    /**
     * @param  MemoryResolver<Memory>  $memory
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Scoped(new IdScope(new Bind('memoryId')))]
        private readonly MemoryResolver $memory,

    ) {}

    /**
     * The resolver of the selection's memory.
     */
    public static function of(MemoryCardSelection $selection): self
    {
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    protected function resolveValue(): MemoryCard
    {
        $memory = $this->memory->resolve();

        return new MemoryCard($memory->asResource());
    }
}
