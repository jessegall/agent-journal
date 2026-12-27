<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when a storage of a project became its previous one.
 */
final readonly class ProjectStorageMadePrevious extends ProjectStorageUpdated {}
