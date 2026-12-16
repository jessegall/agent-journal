<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * An upload and its stored copy were deleted.
 */
final readonly class UploadDeleted implements MessageEvent
{
    public function __construct(public string $inboxId, public string $uploadId) {}
}
