<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\FadeMemories;

use App\Bus\Attributes\Atomic;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use Domain\Memory\Commands\ReviseMemory\ReviseMemoryCommand;
use Domain\Memory\Commands\Support\MemoryCommandHandler;
use Domain\Memory\Models\Memory;
use Domain\Memory\Resolvers\MemoryResolver;
use Generator;
use Illuminate\Support\Collection;

/**
 * @deprecated
 */
#[Atomic]
final readonly class FadeMemoriesHandler extends MemoryCommandHandler
{
    /**
     * @param  MemoryResolver<Collection<int, Memory>>  $memories
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock]
        private MemoryResolver $memories,

    ) {}

    /**
     * @return Generator<int, ReviseMemoryCommand, mixed, void>
     */
    public function handle(FadeMemoriesCommand $command): Generator
    {
        foreach ($this->memories->resolve() as $memory) {
            if ($memory->isLightest()) {
                $memory->fadeAway();

                continue;
            }

            $lighter = $memory->weight - 1;

            yield new ReviseMemoryCommand($memory->id, null, $lighter);
        }
    }
}
