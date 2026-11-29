<?php

declare(strict_types=1);

namespace App\Events\Connections;

use App\Connections\Contracts\ProjectImportEvent;

/**
 * An import of a repository started cloning.
 */
final readonly class ProjectImportCloning implements ConnectionEvent, ProjectImportEvent
{
    public function __construct(public string $importId) {}
}
