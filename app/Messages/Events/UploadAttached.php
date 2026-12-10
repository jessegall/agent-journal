<?php

declare(strict_types=1);

namespace App\Messages\Events;

/**
 * A kept upload is carried by the message it was sent with.
 *
 * @deprecated
 */
final readonly class UploadAttached implements MessageEvent
{
    public function __construct(
        public string $uploadId,
        public string $messageId,
    ) {}
}
