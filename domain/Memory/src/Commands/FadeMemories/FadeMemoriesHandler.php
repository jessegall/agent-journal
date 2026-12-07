<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\FadeMemories;

use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use Domain\Memory\Commands\Support\MemoryCommandHandler;
use Domain\Memory\Models\Memory;
use Domain\Memory\Resolvers\MemoryResolver;
use Illuminate\Support\Collection;

final readonly class FadeMemoriesHandler extends MemoryCommandHandler
{
    /**
     * @param  MemoryResolver<Collection<int, Memory>>  $memories
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION), Lock]
        private MemoryResolver $memories,

    ) {}

    public function handle(FadeMemoriesCommand $command): void
    {
        foreach ($this->memories->resolve() as $memory) {
            $memory->fade();
        }
    }
}
