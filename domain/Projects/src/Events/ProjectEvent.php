<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Projects\Models\Project;

/**
 * Something happened to a project.
 */
#[PlacedIn(Project::class, 'projectId')]
interface ProjectEvent extends BusMessage
{
    /**
     * The number the record goes by.
     */
    public int $number { get; }

    /**
     * The id of the project the event is about.
     */
    public string $projectId { get; }
}
