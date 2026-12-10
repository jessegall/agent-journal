<?php

declare(strict_types=1);

namespace Domain\Chat\Resources;

use Domain\Chat\Enums\ChatMarkType;
use Spatie\LaravelData\Data;

/**
 * A chat mark as it is sent out.
 */
final class ChatMarkResource extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $inboxId,
        public readonly string $actorId,
        public readonly ChatMarkType $type,
        public readonly string $subject,
    ) {}
}
