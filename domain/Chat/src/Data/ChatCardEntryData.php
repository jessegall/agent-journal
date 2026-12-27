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
 * A record in a chat, drawn as the card its domain makes.
 */
#[TypeScript]
final class ChatCardEntryData extends ChatEntryData
{
    #[Computed]
    #[Override]
    #[LiteralTypeScriptType("'".ChatEntryType::Card->value."'")]
    public ChatEntryType $type {
        get => ChatEntryType::Card;
    }

    /**
     * @param  string  $id
     * @param  string  $position
     * @param  string  $actorId
     * @param  ChatAuthorData  $author
     * @param  string  $text
     * @param  string  $at
     * @param  RecordCardData  $card
     * @param  Option<string>  $panelHref  where a closed panel opens when it comes in; none for one that opens nothing
     * @param  string  $quote  the words a reply to the card quotes
     */
    public function __construct(
        string $id,
        string $position,
        string $actorId,
        ChatAuthorData $author,
        string $text,
        string $at,
        public readonly RecordCardData $card,
        public readonly Option $panelHref,
        public readonly string $quote,
    ) {
        parent::__construct($id, $position, $actorId, $author, $text, $at);
    }
}
