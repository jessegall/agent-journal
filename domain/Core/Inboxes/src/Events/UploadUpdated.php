<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use Domain\Core\Inboxes\Contracts\AddressedLineEvent;
use Domain\Core\Inboxes\Contracts\MessageLineEvent;

/**
 * An upload moved to the shared folder, where every agent finds it.
 */
readonly class UploadUpdated implements AddressedLineEvent, MessageEvent, MessageLineEvent, UploadEvent
{
    public function __construct(public string $inboxId, public string $uploadId) {}
}
