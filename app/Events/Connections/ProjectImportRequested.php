<?php

declare(strict_types=1);

namespace App\Events\Connections;

use App\Connections\Contracts\ProjectImportEvent;

/**
 * An import was reserved, or tried again, under its attempt: its clone runs once this commits.
 */
final readonly class ProjectImportRequested implements ConnectionEvent, ProjectImportEvent
{
    public function __construct(public string $importId, public int $attempt) {}
}
