<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Domain\Chat\Enums\ChatMarkType;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * A new chat mark: the chat's inbox, what the actor is doing and what it is about.
 */
final class CreateChatMarkData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $inboxId,
        public readonly ChatMarkType $type,
        #[Max(200)]
        public readonly string $subject = '',
    ) {}
}
