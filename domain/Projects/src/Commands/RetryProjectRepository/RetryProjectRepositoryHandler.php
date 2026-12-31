<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\RetryProjectRepository;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Jobs\StorageJob;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\VolumeRoomReader;
use Generator;

#[Handles(RetryProjectRepositoryCommand::class)]
final readonly class RetryProjectRepositoryHandler extends CommandHandler
{
    public function __construct(private VolumeRoomReader $volumes) {}

    /**
     * Writes down one more try and queues the work that makes the repository.
     *
     * @param  RetryProjectRepositoryCommand  $command
     * @param  Actor  $actor
     * @param  Project  $project
     * @return Generator<int, StorageJob, mixed, StorageOperation>
     */
    public function handle(RetryProjectRepositoryCommand $command, Actor $actor, Project $project): Generator
    {
        $operation = $project->retryRepository($this->volumes->room(), $actor);

        yield $operation->type->jobFor($project->id, $operation->id);

        return $operation;
    }
}
