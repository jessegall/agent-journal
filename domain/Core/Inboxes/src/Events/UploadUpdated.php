<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * An upload moved to the shared folder, where every agent finds it.
 */
readonly class UploadUpdated implements MessageEvent, UploadEvent
{
    public function __construct(public string $inboxId, public string $uploadId) {}
}
