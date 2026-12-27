<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when a folder was linked to a project.
 */
final readonly class ProjectFolderLinked extends ProjectUpdated {}
