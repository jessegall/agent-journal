<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Domain\Chat\Enums\ChatEntryType;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A box of messages between agents in a chat, with the start of the newest one as its words.
 */
#[TypeScript]
final class AgentMessageEntryData extends ChatEntryData
{
    #[Computed]
    #[Override]
    #[LiteralTypeScriptType("'".ChatEntryType::AgentMessage->value."'")]
    public ChatEntryType $type {
        get => ChatEntryType::AgentMessage;
    }

    /**
     * @param  string  $id
     * @param  string  $position
     * @param  string  $actorId
     * @param  ChatAuthorData  $author
     * @param  string  $text
     * @param  string  $at
     * @param  AgentMessageData  $box
     * @param  string  $href  where the messages open beside the chat
     * @param  string  $quote  the words a reply to the box quotes
     */
    public function __construct(
        string $id,
        string $position,
        string $actorId,
        ChatAuthorData $author,
        string $text,
        string $at,
        public readonly AgentMessageData $box,
        public readonly string $href,
        public readonly string $quote,
    ) {
        parent::__construct($id, $position, $actorId, $author, $text, $at);
    }
}
