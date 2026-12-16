<?php

declare(strict_types=1);

namespace Domain\Toolkits\Events;

use Domain\Toolkits\Enums\ArchiveStatus;

/**
 * The check of a release archive began, ended or was saved as tools.
 */
final readonly class ToolkitArchiveChanged implements ToolkitArchiveEvent
{
    public function __construct(public string $archiveId, public ArchiveStatus $status) {}
}
