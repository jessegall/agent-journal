<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when the project storage filled.
 */
final readonly class ProjectStorageFilled extends ProjectStorageUpdated {}
