<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\DeleteMemory;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Memory\Models\Memory;

#[Handles(DeleteMemoryCommand::class)]
final readonly class DeleteMemoryHandler extends CommandHandler
{
    /**
     * Deletes the memory.
     */
    public function handle(Memory $memory): void
    {
        $memory->delete();
    }
}
