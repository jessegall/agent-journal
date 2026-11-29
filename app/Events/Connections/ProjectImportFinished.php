<?php

declare(strict_types=1);

namespace App\Events\Connections;

use App\Connections\Contracts\ProjectImportEvent;
use App\Projects\Enums\ProjectImportStatus;

/**
 * An import ended: published as a project, or failed with its reason kept.
 */
final readonly class ProjectImportFinished implements ConnectionEvent, ProjectImportEvent
{
    public function __construct(public string $importId, public ProjectImportStatus $status) {}
}
