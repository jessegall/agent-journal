<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when the project storage deletion cancelled.
 */
final readonly class ProjectStorageDeletionCancelled extends ProjectStorageUpdated {}
