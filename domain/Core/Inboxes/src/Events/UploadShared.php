<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * Raised when an upload was shared.
 */
final readonly class UploadShared extends UploadUpdated {}
