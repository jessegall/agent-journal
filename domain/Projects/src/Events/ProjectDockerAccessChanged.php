<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when the Docker access of a project was changed.
 */
final readonly class ProjectDockerAccessChanged extends ProjectUpdated {}
