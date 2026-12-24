<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Options\Option;
use Domain\Chat\Enums\ChatEntryType;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A record in a chat that its own domain draws where it came up.
 */
#[TypeScript]
final class ChatMomentEntryData extends ChatEntryData
{
    #[Computed]
    #[Override]
    #[LiteralTypeScriptType("'".ChatEntryType::Moment->value."'")]
    public ChatEntryType $type {
        get => ChatEntryType::Moment;
    }

    /**
     * @param  string  $id
     * @param  string  $position
     * @param  string  $actorId
     * @param  ChatAuthorData  $author
     * @param  string  $text
     * @param  string  $at
     * @param  RecordMomentData  $moment
     * @param  Option<string>  $href  where what it is about opens beside the chat
     */
    public function __construct(
        string $id,
        string $position,
        string $actorId,
        ChatAuthorData $author,
        string $text,
        string $at,
        public readonly RecordMomentData $moment,
        public readonly Option $href,
    ) {
        parent::__construct($id, $position, $actorId, $author, $text, $at);
    }
}
