<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when agents on the server may work in the linked folder.
 */
final readonly class ProjectLinkAgentsAllowed extends ProjectLinkUpdated {}
