<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use Domain\Core\Inboxes\Contracts\AddressedLineEvent;
use Domain\Core\Inboxes\Contracts\MessageLineEvent;

/**
 * An upload and its stored copy were deleted.
 */
final readonly class UploadDeleted implements AddressedLineEvent, MessageEvent, MessageLineEvent, UploadEvent
{
    public function __construct(public string $inboxId, public string $uploadId) {}
}
