<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when the project storage deletion started.
 */
final readonly class ProjectStorageDeletionStarted extends ProjectStorageUpdated {}
