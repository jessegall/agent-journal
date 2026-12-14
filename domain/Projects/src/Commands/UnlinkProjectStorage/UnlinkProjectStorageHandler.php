<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\UnlinkProjectStorage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Projects\Models\Project;
use Generator;

#[Handles(UnlinkProjectStorageCommand::class)]
final readonly class UnlinkProjectStorageHandler extends CommandHandler
{
    /**
     * Writes the unlink down, queues its work and gives the project back.
     *
     * @param  UnlinkProjectStorageCommand  $command
     * @param  Project  $project
     * @return Generator<int, BusMessage, mixed, Project>
     */
    public function handle(UnlinkProjectStorageCommand $command, Project $project): Generator
    {
        $storage = $project->getStorage($command->storageId);
        $operation = $project->unlinkStorage($storage);

        yield from $operation->type->jobFor($command->projectId, $operation->id);

        return $project;
    }
}
