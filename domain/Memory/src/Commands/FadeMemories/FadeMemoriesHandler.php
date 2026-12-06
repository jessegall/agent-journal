<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\FadeMemories;

use App\Support\Resolver\Attributes\Locked;
use Domain\Memory\Commands\Support\MemoryCommandHandler;
use Domain\Memory\Models\Memory;
use Domain\Memory\Resolvers\MemoryResolver;

final readonly class FadeMemoriesHandler extends MemoryCommandHandler
{
    /**
     * @param  MemoryResolver<Memory>  $memory
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private MemoryResolver $memory,

    ) {}

    public function handle(FadeMemoriesCommand $command): void
    {
        foreach (array_values($this->memory->owned()->many()->resolve()->all()) as $memory) {
            $memory->fade();
        }
    }
}
