<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Http\Data\TextBlockData;
use Domain\Chat\Enums\ChatEntryType;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One message the agent of a chat wrote to several agents at once.
 */
#[TypeScript]
final class BulkMessageEntryData extends ChatEntryData
{
    #[Computed]
    #[Override]
    #[LiteralTypeScriptType("'".ChatEntryType::BulkMessage->value."'")]
    public ChatEntryType $type {
        get => ChatEntryType::BulkMessage;
    }

    /**
     * @param  string  $id
     * @param  string  $position
     * @param  string  $actorId
     * @param  ChatAuthorData  $author
     * @param  string  $text
     * @param  string  $at
     * @param  string  $bulkId  what the messages to the agents have in common, by which a changed line finds its card
     * @param  string  $html
     * @param  list<TextBlockData>  $textBlocks  the parts of its text when it holds a code block
     * @param  bool  $requestsAnswer
     * @param  list<BulkReceiverData>  $receivers  the agents it went to, the first written to first
     * @param  string  $quote  the words a reply to the card quotes
     */
    public function __construct(
        string $id,
        string $position,
        string $actorId,
        ChatAuthorData $author,
        string $text,
        string $at,
        public readonly string $bulkId,
        public readonly string $html,
        #[DataCollectionOf(TextBlockData::class)]
        public readonly array $textBlocks,
        public readonly bool $requestsAnswer,
        #[DataCollectionOf(BulkReceiverData::class)]
        public readonly array $receivers,
        public readonly string $quote,
    ) {
        parent::__construct($id, $position, $actorId, $author, $text, $at);
    }
}
