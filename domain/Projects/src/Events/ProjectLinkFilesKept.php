<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when the files of a linked folder were kept.
 */
final readonly class ProjectLinkFilesKept extends ProjectLinkUpdated {}
