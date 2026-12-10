<?php

declare(strict_types=1);

namespace Domain\Inboxes\Resources;

use Spatie\LaravelData\Data;

/**
 * An upload as it is sent out.
 */
final class UploadResource extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $inboxId,
        public readonly string|null $messageId,
        public readonly string $actorKey,
        public readonly string $name,
        public readonly string $mimeType,
        public readonly int $size,
    ) {}
}
