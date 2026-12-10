<?php

declare(strict_types=1);

namespace App\Messages\Events;

/**
 * A file a user attached was kept in the uploads place, not yet carried by a message.
 *
 * @deprecated
 */
final readonly class UploadStored implements MessageEvent
{
    public function __construct(
        public string $uploadId,
    ) {}
}
