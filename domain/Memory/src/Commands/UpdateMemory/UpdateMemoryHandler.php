<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\UpdateMemory;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Memory\Data\UpdateMemoryData;
use Domain\Memory\Models\Memory;

#[Handles(UpdateMemoryCommand::class)]
final readonly class UpdateMemoryHandler extends CommandHandler
{
    /**
     * Updates the memory with the given changes.
     */
    public function handle(Memory $memory, UpdateMemoryData $data): Memory
    {
        $memory->updateWith($data);

        return $memory;
    }
}
