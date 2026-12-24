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
 * What the agent of a chat and its subagent wrote each other.
 */
#[TypeScript]
final class SubagentMessageEntryData extends ChatEntryData
{
    #[Computed]
    #[Override]
    #[LiteralTypeScriptType("'".ChatEntryType::SubagentMessage->value."'")]
    public ChatEntryType $type {
        get => ChatEntryType::SubagentMessage;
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
     * @param  SubagentMessageData  $message
     * @param  bool  $requestsAnswer
     * @param  string  $href  where the subagent opens beside the chat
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
        public readonly SubagentMessageData $message,
        public readonly bool $requestsAnswer,
        public readonly string $href,
    ) {
        parent::__construct($id, $position, $actorId, $author, $text, $at);
    }
}
