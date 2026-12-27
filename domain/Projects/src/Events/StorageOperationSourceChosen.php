<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when the source of a storage operation was chosen.
 */
final readonly class StorageOperationSourceChosen extends StorageOperationUpdated {}
