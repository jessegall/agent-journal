<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\CreateTask;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Tasks\Commands\TaskCommand;
use Domain\Tasks\Data\CreateTaskData;

/**
 * Creates an open task with the next task number.
 */
final readonly class CreateTaskCommand extends TaskCommand implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        public CreateTaskData $data,
    ) {}
}
