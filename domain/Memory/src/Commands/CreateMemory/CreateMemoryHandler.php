<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\CreateMemory;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Models\Memory;

#[Handles(CreateMemoryCommand::class)]
final readonly class CreateMemoryHandler extends CommandHandler
{
    /**
     * Creates the memory with the next number.
     */
    public function handle(Actor $actor, CreateMemoryData $data): Memory
    {
        return Memory::create($actor, $data);
    }
}
