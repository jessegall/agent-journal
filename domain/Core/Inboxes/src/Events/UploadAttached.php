<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * An upload was attached to the message it was stored for.
 */
final readonly class UploadAttached implements MessageEvent, UploadEvent
{
    public function __construct(
        public string $inboxId,
        public string $uploadId,
        public string $messageId,
    ) {}
}
