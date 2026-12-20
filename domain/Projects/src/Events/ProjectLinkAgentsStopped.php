<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when agents on the server may no longer work in the linked folder.
 */
final readonly class ProjectLinkAgentsStopped extends ProjectLinkUpdated {}
