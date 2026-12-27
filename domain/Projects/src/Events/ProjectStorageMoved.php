<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when a storage of a project was moved.
 */
final readonly class ProjectStorageMoved extends ProjectStorageUpdated {}
