<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * A file was stored in an inbox.
 */
final readonly class UploadCreated implements MessageEvent
{
    public function __construct(
        public string $inboxId,
        public string $uploadId,
    ) {}
}
