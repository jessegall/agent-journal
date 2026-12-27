<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when somebody chose which files a transfer moves.
 */
final readonly class ProjectTransferChosen extends ProjectTransferUpdated {}
