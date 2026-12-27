<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when the deletion of a storage was started.
 */
final readonly class ProjectStorageDeletionStarted extends ProjectStorageUpdated {}
