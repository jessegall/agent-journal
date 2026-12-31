<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\TextBlockData;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Chat\Enums\ChatEntryType;
use Domain\Chat\Http\Menus\MessageMenu;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A message in a chat, with how far it has come, its files, its reactions and what was made of it.
 */
#[TypeScript]
final class ChatMessageEntryData extends ChatEntryData
{
    #[Computed]
    #[Override]
    #[LiteralTypeScriptType("'".ChatEntryType::Message->value."'")]
    public ChatEntryType $type {
        get => ChatEntryType::Message;
    }

    /**
     * {@inheritDoc}
     *
     * @var Option<MenuReferenceData>
     */
    #[Computed]
    #[Override]
    public Option $contextMenu {
        get => new Some(MenuReferenceData::to(MessageMenu::class, $this->id));
    }

    /**
     * @param  string  $id
     * @param  string  $position
     * @param  string  $actorId
     * @param  ChatAuthorData  $author
     * @param  string  $text
     * @param  string  $at
     * @param  bool  $isByViewer
     * @param  string  $html
     * @param  list<TextBlockData>  $textBlocks  the parts of its text when it holds a code block
     * @param  Option<ChatReplyData>  $replyTo  the message it answers
     * @param  MessageDeliveryData  $delivery  how far it has come to the other members
     * @param  list<ChatAttachmentData>  $attachments
     * @param  list<ChatReactionData>  $reactions
     * @param  list<ChatMessageRecordData>  $records  what was made of it, such as a task
     * @param  bool  $isEdited  whether the writer changed its text
     * @param  bool  $requestsAnswer
     * @param  bool  $isImportant  whether its writer said that the user has to see it
     * @param  bool  $isNarration  whether its writer wrote it on the way, to nobody
     * @param  bool  $isMissed  whether it answers the viewer or is important, and was not on their screen yet
     * @param  Option<ChatAuthorData>  $writtenFor  the agent whose message started the turn these words open
     * @param  list<WrittenPlaceData>  $places  the lines of its text that are drawn as links
     */
    public function __construct(
        string $id,
        string $position,
        string $actorId,
        ChatAuthorData $author,
        string $text,
        string $at,
        bool $isByViewer,
        public readonly string $html,
        #[DataCollectionOf(TextBlockData::class)]
        public readonly array $textBlocks,
        public readonly Option $replyTo,
        public readonly MessageDeliveryData $delivery,
        #[DataCollectionOf(ChatAttachmentData::class)]
        public readonly array $attachments,
        #[DataCollectionOf(ChatReactionData::class)]
        public readonly array $reactions,
        #[DataCollectionOf(ChatMessageRecordData::class)]
        public readonly array $records,
        public readonly bool $isEdited,
        public readonly bool $requestsAnswer,
        public readonly bool $isImportant,
        public readonly bool $isNarration,
        public readonly bool $isMissed,
        public readonly Option $writtenFor,
        #[DataCollectionOf(WrittenPlaceData::class)]
        public readonly array $places = [],
    ) {
        parent::__construct($id, $position, $actorId, $author, $text, $at, $isByViewer);
    }
}
