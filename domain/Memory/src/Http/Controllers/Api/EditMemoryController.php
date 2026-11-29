<?php

declare(strict_types=1);

namespace Domain\Memory\Http\Controllers\Api;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use Domain\Memory\Api\EditMemoryPayload;
use Domain\Memory\Api\MemoryReference;
use Domain\Memory\Commands\EditMemory\EditMemoryCommand;

/**
 * Edits a memory.
 */
final readonly class EditMemoryController
{
    #[Dispatches(EditMemoryCommand::class)]
    public function __invoke(EditMemoryPayload $call, CommandBus $commands): MemoryReference
    {
        $command = new EditMemoryCommand($call->memoryId, $call->revision, $call->text, $call->weight);

        return MemoryReference::from(['memoryId' => $commands->run($command)]);
    }
}
