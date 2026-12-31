<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use Domain\Core\Inboxes\Contracts\AddressedLineEvent;
use Domain\Core\Inboxes\Contracts\MessageLineEvent;

/**
 * An upload was attached to the message it was stored for.
 */
final readonly class UploadAttached implements AddressedLineEvent, MessageEvent, MessageLineEvent, UploadEvent
{
    public function __construct(
        public string $inboxId,
        public string $uploadId,
        public string $messageId,
    ) {}
}
