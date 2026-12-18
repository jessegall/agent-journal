<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when the project storage access awaited.
 */
final readonly class ProjectStorageAccessAwaited extends ProjectStorageUpdated {}
