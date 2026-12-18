<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when the project backup restored.
 */
final readonly class ProjectBackupRestored extends ProjectBackupUpdated {}
