<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Options\Option;
use App\Http\Data\TextBlockData;
use Domain\Chat\Enums\ChatEntryType;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the agent of a chat and its child agent wrote each other.
 */
#[TypeScript]
final class WorkMessageEntryData extends ChatEntryData
{
    #[Computed]
    #[Override]
    #[LiteralTypeScriptType("'".ChatEntryType::WorkMessage->value."'")]
    public ChatEntryType $type {
        get => ChatEntryType::WorkMessage;
    }

    /**
     * @param  string  $id
     * @param  string  $position
     * @param  string  $actorId
     * @param  ChatAuthorData  $author
     * @param  string  $text
     * @param  string  $at
     * @param  string  $html
     * @param  list<TextBlockData>  $textBlocks  the parts of its text when it holds a code block
     * @param  WorkMessageData  $message
     * @param  bool  $requestsAnswer
     * @param  Option<ChatReplyData>  $answered  the message to several agents it answers; none for any other
     * @param  string  $href  where the child agent opens beside the chat
     * @param  string  $quote  the words a reply to the box quotes
     */
    public function __construct(
        string $id,
        string $position,
        string $actorId,
        ChatAuthorData $author,
        string $text,
        string $at,
        public readonly string $html,
        #[DataCollectionOf(TextBlockData::class)]
        public readonly array $textBlocks,
        public readonly WorkMessageData $message,
        public readonly bool $requestsAnswer,
        public readonly Option $answered,
        public readonly string $href,
        public readonly string $quote,
    ) {
        parent::__construct($id, $position, $actorId, $author, $text, $at);
    }
}
