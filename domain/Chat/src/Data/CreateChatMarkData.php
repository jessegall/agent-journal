<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Http\Enums\Icon;
use Domain\Chat\Enums\ChatMarkType;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * A new chat mark: the chat's inbox, what the actor is doing and what it is about.
 */
final class CreateChatMarkData extends Data
{
    /**
     * @param  array<string, string>|Optional  $details
     */
    public function __construct(
        #[Ulid]
        public readonly string $inboxId,
        public readonly ChatMarkType $type,
        #[Max(200)]
        public readonly string $subject = '',
        public readonly Icon|Optional $icon = new Optional(),
        public readonly array|Optional $details = new Optional(),
    ) {}
}
