<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\StartStorageInspection;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Projects\Jobs\InspectStorage;
use Domain\Projects\Models\Project;
use Generator;

#[Handles(StartStorageInspectionCommand::class)]
final readonly class StartStorageInspectionHandler extends CommandHandler
{
    /**
     * Queues the check and gives the project back.
     *
     * @param  StartStorageInspectionCommand  $command
     * @param  Project  $project
     * @return Generator<int, BusMessage, mixed, Project>
     */
    public function handle(StartStorageInspectionCommand $command, Project $project): Generator
    {
        yield new InspectStorage($command->projectId);

        return $project;
    }
}
