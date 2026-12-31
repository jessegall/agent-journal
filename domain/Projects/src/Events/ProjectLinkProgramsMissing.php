<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when the linked machine has no program to run.
 */
final readonly class ProjectLinkProgramsMissing extends ProjectLinkUpdated {}
