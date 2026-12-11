<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a project.
 */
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
