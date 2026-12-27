<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Raised when an operation on a storage was agreed to.
 */
final readonly class StorageOperationAgreed extends StorageOperationUpdated {}
