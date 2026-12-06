<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\FadeMemories;

use App\Support\Resolver\Attributes\Resolver;
use Domain\Memory\Commands\Support\MemoryCommandHandler;
use Domain\Memory\Resolvers\MemoryResolver;

final readonly class FadeMemoriesHandler extends MemoryCommandHandler
{
    public function __construct(#[Resolver(lock: true)]
        private MemoryResolver $memoryResolver) {}

    public function handle(FadeMemoriesCommand $command): void
    {
        foreach (array_values($this->memoryResolver->ownedForUpdate()->many()->resolve()->all()) as $memory) {
            $memory->fade();
        }
    }
}
