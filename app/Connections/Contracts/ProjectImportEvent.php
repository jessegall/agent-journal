<?php

declare(strict_types=1);

namespace App\Connections\Contracts;

use App\Contracts\Events\Event;

/**
 * A step of an import of a repository into a hosted project.
 */
interface ProjectImportEvent extends Event
{
    public string $importId { get; }
}
