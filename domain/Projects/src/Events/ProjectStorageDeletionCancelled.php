<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when the deletion of a storage was cancelled.
 */
final readonly class ProjectStorageDeletionCancelled extends ProjectStorageUpdated {}
