<?php

declare(strict_types=1);

namespace App\Messages\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A kept upload is carried by the message it was sent with.
 */
final readonly class UploadAttached implements MessageEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $uploadId,
        public string $messageId,
    ) {}
}
