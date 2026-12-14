<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to what is left of a deleted project.
 */
interface ProjectLeftoverEvent extends BusMessage
{
    /**
     * The id of what is left of the deleted project.
     */
    public string $deletedId { get; }

    /**
     * The id the project had before it was deleted.
     */
    public string $projectId { get; }
}
