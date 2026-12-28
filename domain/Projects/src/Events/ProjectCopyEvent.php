<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Projects\Models\Project;

/**
 * Something changed in how copies of a project are made, or in the folder it is linked to.
 */
#[PlacedIn(Project::class, 'projectId')]
interface ProjectCopyEvent extends BusMessage
{
    /**
     * The id of the project.
     */
    public string $projectId { get; }
}
