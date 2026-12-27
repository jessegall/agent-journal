<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when a backup of a project was restored.
 */
final readonly class ProjectBackupRestored extends ProjectBackupUpdated {}
