<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when a backup of a project was tested.
 */
final readonly class ProjectBackupTested extends ProjectBackupUpdated {}
