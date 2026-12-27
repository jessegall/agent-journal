<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when the folder of a project was unlinked.
 */
final readonly class ProjectLinkFolderUnlinked extends ProjectLinkUpdated {}
