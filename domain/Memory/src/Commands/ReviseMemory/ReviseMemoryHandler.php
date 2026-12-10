<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\ReviseMemory;

use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Memory\Commands\Support\MemoryCommandHandler;
use Domain\Memory\Models\Memory;
use Domain\Memory\Resolvers\MemoryResolver;

/**
 * Makes the one change of the memory its command names.
 */
final readonly class ReviseMemoryHandler extends MemoryCommandHandler
{
    /**
     * @param  MemoryResolver<Memory>  $memory
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private MemoryResolver $memory,

    ) {}

    public function handle(ReviseMemoryCommand $command): void
    {
        $memory = $this->memory->resolve();

        $memory->revise($command->text, $command->weight);
    }
}
