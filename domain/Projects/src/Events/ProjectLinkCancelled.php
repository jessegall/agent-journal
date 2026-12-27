<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when the link of a project was cancelled.
 */
final readonly class ProjectLinkCancelled extends ProjectLinkUpdated {}
