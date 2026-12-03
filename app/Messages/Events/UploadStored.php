<?php

declare(strict_types=1);

namespace App\Messages\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A file a user attached was kept in the uploads place, not yet carried by a message.
 */
final readonly class UploadStored implements MessageEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $uploadId,
    ) {}
}
