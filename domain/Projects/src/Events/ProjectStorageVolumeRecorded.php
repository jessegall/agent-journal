<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when the volume of a storage was recorded.
 */
final readonly class ProjectStorageVolumeRecorded extends ProjectStorageUpdated {}
