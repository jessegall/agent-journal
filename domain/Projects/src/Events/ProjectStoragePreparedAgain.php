<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when a volume whose repository could not be made is taken up once more.
 */
final readonly class ProjectStoragePreparedAgain extends ProjectStorageUpdated {}
