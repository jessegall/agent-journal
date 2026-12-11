<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Domain\Chat\Enums\ChatEntryType;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One entry of a chat as the chat page draws it: a message or a mark, its actor, its text and its moment.
 */
#[TypeScript]
final class ChatEntryData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly ChatEntryType $type,
        #[Ulid]
        public readonly string $actorId,
        public readonly string $text,
        public readonly string $at,
    ) {}

    /**
     * The entry of a message.
     */
    public static function ofMessage(string $id, string $actorId, string $text, string $at): self
    {
        return new self($id, ChatEntryType::Message, $actorId, $text, $at);
    }
}
