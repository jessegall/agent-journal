<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when a volume of a project started to wait for its files.
 */
final readonly class ProjectStorageVolumeFillAwaited extends ProjectStorageUpdated {}
