<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when a storage of a project started to wait for access.
 */
final readonly class ProjectStorageAccessAwaited extends ProjectStorageUpdated {}
