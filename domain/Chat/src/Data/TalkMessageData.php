<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\TextBlockData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One message of a talk between agents, to read beside the chat of one of them.
 */
#[TypeScript]
final class TalkMessageData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  ChatAuthorData  $author
     * @param  bool  $isByAssignee
     * @param  bool  $isOwn  whether the agent of the chat wrote it, whose messages stand on the right
     * @param  string  $at
     * @param  string  $text
     * @param  string  $html
     * @param  list<TextBlockData>  $textBlocks  the parts of its text when it holds a code block
     * @param  list<ChatAttachmentData>  $attachments
     * @param  Option<string>  $changes  how many files a child agent changed, for a report of one that changed any
     * @param  bool  $requestsAnswer
     * @param  bool  $isNarration  whether its writer wrote it on the way, to nobody
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly ChatAuthorData $author,
        public readonly bool $isByAssignee,
        public readonly bool $isOwn,
        public readonly string $at,
        public readonly string $text,
        public readonly string $html,
        #[DataCollectionOf(TextBlockData::class)]
        public readonly array $textBlocks,
        #[DataCollectionOf(ChatAttachmentData::class)]
        public readonly array $attachments,
        public readonly Option $changes,
        public readonly bool $requestsAnswer,
        public readonly bool $isNarration,
    ) {}

    /**
     * A message in the inbox the agent of the chat shares with other agents.
     */
    public static function ofMessage(ChatMessageEntryData $message, bool $isOwn, bool $isByAssignee = false): self
    {
        return new self(
            $message->id,
            $message->actorId,
            $message->author,
            isByAssignee: $isByAssignee,
            isOwn: $isOwn,
            at: $message->at,
            text: $message->text,
            html: $message->html,
            textBlocks: $message->textBlocks,
            attachments: $message->attachments,
            changes: new None(),
            requestsAnswer: $message->requestsAnswer,
            isNarration: $message->isNarration,
        );
    }

    /**
     * What the agent of the chat and its child agent wrote each other.
     */
    public static function fromTalkEntryData(TalkEntryData $entry): self
    {
        $message = $entry->message;

        return new self(
            $entry->id,
            $entry->actorId,
            $entry->author,
            isByAssignee: $message->isByAssignee,
            isOwn: ! $message->isByAssignee,
            at: $entry->at,
            text: $entry->text,
            html: $entry->html,
            textBlocks: $entry->textBlocks,
            attachments: [],
            changes: $message->changes,
            requestsAnswer: $entry->requestsAnswer,
            isNarration: false,
        );
    }
}
