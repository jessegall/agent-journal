<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * A try of a project's storage work broke off on an error nobody foresaw.
 */
final readonly class StorageOperationBrokeOff extends StorageOperationUpdated {}
