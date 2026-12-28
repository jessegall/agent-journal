<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * A piece of work on a project's storage is over, whether it succeeded or not.
 */
final readonly class StorageOperationEnded extends StorageOperationUpdated implements StorageWorkEvent {}
