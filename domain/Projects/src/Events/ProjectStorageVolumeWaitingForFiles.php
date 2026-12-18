<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when the project storage volume waiting for files.
 */
final readonly class ProjectStorageVolumeWaitingForFiles extends ProjectStorageUpdated {}
