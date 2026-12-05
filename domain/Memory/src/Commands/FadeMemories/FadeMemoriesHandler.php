<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\FadeMemories;

use Domain\Memory\Commands\Support\MemoryCommandHandler;
use Domain\Memory\Models\Memory;

final readonly class FadeMemoriesHandler extends MemoryCommandHandler
{
    public function handle(FadeMemoriesCommand $command): void
    {
        foreach (Memory::findOwnedForUpdate() as $memory) {
            $memory->fade();
        }
    }
}
