<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when the project storage reconnected.
 */
final readonly class ProjectStorageReconnected extends ProjectStorageUpdated {}
