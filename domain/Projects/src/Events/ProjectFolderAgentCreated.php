<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when an agent on the server starts to work in the linked folder of a project.
 */
final readonly class ProjectFolderAgentCreated extends ProjectUpdated {}
