<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when the project docker access changed.
 */
final readonly class ProjectDockerAccessChanged extends ProjectUpdated {}
