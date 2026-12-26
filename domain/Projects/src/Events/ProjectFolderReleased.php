<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

use App\Engine\Drivers\Contracts\StartPreparationEvent;

/**
 * A writer gave back the project folders it held.
 */
final readonly class ProjectFolderReleased implements ProjectEvent, StartPreparationEvent
{
    public function __construct(public string $projectId, public int $number) {}
}
