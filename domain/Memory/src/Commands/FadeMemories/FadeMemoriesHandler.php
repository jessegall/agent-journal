<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\FadeMemories;

use Domain\Memory\Commands\Support\MemoryCommandHandler;
use Domain\Memory\Resolvers\MemoryResolver;

final readonly class FadeMemoriesHandler extends MemoryCommandHandler
{
    public function handle(FadeMemoriesCommand $command): void
    {
        foreach (array_values(MemoryResolver::ownedForUpdate()->locked()->many()->resolve()->all()) as $memory) {
            $memory->fade();
        }
    }
}
