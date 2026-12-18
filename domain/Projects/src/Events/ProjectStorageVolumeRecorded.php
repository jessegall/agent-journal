<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when the project storage volume recorded.
 */
final readonly class ProjectStorageVolumeRecorded extends ProjectStorageUpdated {}
