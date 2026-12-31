<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use Domain\Core\Inboxes\Contracts\AddressedLineEvent;
use Domain\Core\Inboxes\Contracts\MessageLineEvent;

/**
 * A file was stored in an inbox.
 */
final readonly class UploadCreated implements AddressedLineEvent, MessageEvent, MessageLineEvent, UploadEvent
{
    public function __construct(
        public string $inboxId,
        public string $uploadId,
    ) {}
}
