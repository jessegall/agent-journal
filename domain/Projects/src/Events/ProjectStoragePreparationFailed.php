<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when the repository of a project could not be made in its volume.
 */
final readonly class ProjectStoragePreparationFailed extends ProjectStorageUpdated {}
