<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\TextBlockData;
use App\Http\Dialogs\Enums\DialogHeight;
use App\Http\Menus\Contracts\Contextual;
use App\Http\Menus\Data\MenuReferenceData;
use App\Http\Support\LineBreakStyle;
use App\Http\Support\SafeMarkdown;
use Domain\Chat\Enums\ChatEntryType;
use Domain\Chat\Enums\MessageDelivery;
use Domain\Chat\Http\Menus\MarkMenu;
use Domain\Chat\Http\Menus\MessageMenu;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One entry of a chat as the chat page draws it: a message or a mark, who wrote it, whether the viewer did, its text
 * as written and as HTML, and its moment.
 */
#[TypeScript]
final class ChatEntryData extends JournalData implements Contextual
{
    /**
     * The entry's menu: that of its message or its mark; none for a card.
     *
     * @var Option<MenuReferenceData>
     */
    #[Computed]
    public Option $contextMenu {
        get => match ($this->type) {
            ChatEntryType::Message => new Some(MenuReferenceData::to(MessageMenu::class, $this->id)),
            ChatEntryType::Mark => new Some(MenuReferenceData::to(MarkMenu::class, $this->id)),
            ChatEntryType::Card,
            ChatEntryType::Moment,
            ChatEntryType::AgentMessage,
            ChatEntryType::SubagentMessage => new None(),
        };
    }

    /**
     * @param  string  $id
     * @param  Option<Icon>  $icon  the icon of a mark; none for a message
     * @param  list<ChatMarkDetailData>  $details
     * @param  Option<ChatReplyData>  $replyTo  the message a message answers; none for a mark or a first word
     * @param  MessageDeliveryData  $delivery  how far the message has come to the other members; read for a mark
     * @param  list<ChatAttachmentData>  $attachments  the files given with a message; none for a mark
     * @param  Option<RecordCardData>  $card  the card of the record the entry gives a place; none for any other entry
     * @param  list<ChatReactionData>  $reactions  the reactions under a message; none for any other entry
     * @param  bool  $isBoundary  whether the entry is a compaction or a change of the agent, which stands across the conversation outside any group
     * @param  string  $position  its place in the chat, a text that sorts as the entries do
     * @param  ChatEntryType  $type
     * @param  string  $actorId
     * @param  ChatAuthorData  $author
     * @param  bool  $isByViewer
     * @param  string  $text
     * @param  string  $html
     * @param  string  $at
     * @param  list<TextBlockData>  $textBlocks  the parts of a message's text when it holds a code block; none otherwise
     * @param  Option<DialogHeight>  $dialogHeight  how high the dialog of a mark opens; none for any other entry
     * @param  bool  $isInline  whether a mark stands in the chat itself, outside the folded steps
     * @param  Option<string>  $href  the address of the record a mark opens beside the chat; none for one with a dialog
     * @param  Option<string>  $groupLine  the words for several of these lines after each other, with :count in them
     * @param  Option<AgentMessageData>  $agentMessage  the box of messages between agents; none for any other entry
     * @param  bool  $isEdited  whether the writer of a message changed its text
     * @param  list<ChatMessageRecordData>  $records  what was made of a message, such as a task
     * @param  Option<string>  $panelHref  where a closed panel opens when the entry comes in; none for one that opens nothing
     * @param  Option<SubagentMessageData>  $subagentMessage  what the agent and a subagent wrote each other; none for any other entry
     * @param  Option<RecordMomentData>  $moment  a record as its own domain draws it; none for any other entry
     * @param  Option<ChatSearchData>|Optional  $search  the results shown by a search mark
     * @param  bool|Optional  $requestsAnswer  whether the author asks for an answer, when the entry is a message
     * @param  bool  $isMissed  whether the message answers one of the viewer, who has not seen it yet
     * @param  Option<AgentChangeData>  $agentChange  the account, model or effort the agent went on with; none for any other entry
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $position,
        public readonly ChatEntryType $type,
        #[Ulid]
        public readonly string $actorId,
        public readonly ChatAuthorData $author,
        public readonly bool $isByViewer,
        public readonly string $text,
        public readonly string $html,
        public readonly string $at,
        public readonly Option $icon,
        #[DataCollectionOf(ChatMarkDetailData::class)]
        public readonly array $details,
        public readonly Option $replyTo,
        public readonly MessageDeliveryData $delivery,
        #[DataCollectionOf(ChatAttachmentData::class)]
        public readonly array $attachments,
        public readonly Option $card,
        #[DataCollectionOf(ChatReactionData::class)]
        public readonly array $reactions = [],
        public readonly bool $isBoundary = false,
        #[DataCollectionOf(TextBlockData::class)]
        public readonly array $textBlocks = [],
        public readonly Option $dialogHeight = new None(),
        public readonly bool $isInline = false,
        public readonly Option $href = new None(),
        public readonly Option $groupLine = new None(),
        public readonly Option $agentMessage = new None(),
        public readonly bool $isEdited = false,
        #[DataCollectionOf(ChatMessageRecordData::class)]
        public readonly array $records = [],
        public readonly Option $panelHref = new None(),
        public readonly Option $subagentMessage = new None(),
        public readonly Option $moment = new None(),
        public readonly Option|Optional $search = new Optional(),
        public readonly bool|Optional $requestsAnswer = new Optional(),
        public readonly bool $isMissed = false,
        public readonly Option $agentChange = new None(),
    ) {}

    /**
     * The line that says the agent goes on with another account, model or effort, which stands across the conversation.
     */
    public static function ofAgentChange(
        string $id,
        string $position,
        string $actorId,
        ChatAuthorData $author,
        string $at,
        AgentChangeData $change,
    ): self {
        return new self(
            $id,
            $position,
            ChatEntryType::Mark,
            $actorId,
            $author,
            false,
            $change->text,
            e($change->text),
            $at,
            None::create(),
            [],
            None::create(),
            MessageDeliveryData::of(MessageDelivery::Read),
            [],
            None::create(),
            isBoundary: true,
            agentChange: new Some($change),
        );
    }

    /**
     * The entry of what the agent of the chat and its subagent wrote each other, which opens the subagent.
     */
    public static function ofSubagentMessage(
        string $id,
        string $position,
        string $actorId,
        ChatAuthorData $author,
        string $text,
        string $shownText,
        string $at,
        string $href,
        SubagentMessageData $message,
        bool $requestsAnswer,
    ): self {
        return new self(
            $id,
            $position,
            ChatEntryType::SubagentMessage,
            $actorId,
            $author,
            false,
            $text,
            SafeMarkdown::htmlOf($shownText, LineBreakStyle::Kept),
            $at,
            None::create(),
            [],
            None::create(),
            MessageDeliveryData::of(MessageDelivery::Read),
            [],
            None::create(),
            textBlocks: TextBlockData::listOf($shownText, $id, LineBreakStyle::Kept),
            href: new Some($href),
            subagentMessage: new Some($message),
            requestsAnswer: $requestsAnswer,
        );
    }

    /**
     * The entry of a message, its Markdown text drawn as safe HTML.
     *
     * @param  MessageContract  $message
     * @param  string  $shownText  its text as a user reads it
     * @param  ChatAuthorData  $author
     * @param  bool  $isByViewer
     * @param  Option<ChatReplyData>  $replyTo
     * @param  MessageDelivery  $delivery
     * @param  list<ChatAttachmentData>  $attachments
     * @param  list<ChatReactionData>  $reactions
     * @param  array  $records
     * @param  bool  $isMissed
     * @return self
     */
    public static function ofMessage(
        MessageContract $message,
        string $shownText,
        ChatAuthorData $author,
        bool $isByViewer,
        Option $replyTo,
        MessageDelivery $delivery,
        array $attachments,
        array $reactions,
        array $records,
        bool $isMissed,
    ): self {
        $html = SafeMarkdown::htmlOf($shownText, LineBreakStyle::Kept);
        $textBlocks = TextBlockData::listOf($shownText, $message->id, LineBreakStyle::Kept);
        $at = $message->createdAt->toIso8601String();
        $position = ChronologicalPosition::at($message->createdAt, $message->id)->toText();

        return new self(
            $message->id,
            $position,
            ChatEntryType::Message,
            $message->actorId,
            $author,
            $isByViewer,
            $message->body,
            $html,
            $at,
            None::create(),
            [],
            $replyTo,
            MessageDeliveryData::of($delivery),
            $attachments,
            None::create(),
            $reactions,
            false,
            $textBlocks,
            isEdited: $message->version > 1,
            records: $records,
            requestsAnswer: $message->requestsAnswer,
            isMissed: $isMissed,
        );
    }

    /**
     * The chat entry of a mark: its line, icon and public details, and whether it is a compaction.
     *
     * @param  string  $id
     * @param  string  $position
     * @param  ChatAuthorData  $author
     * @param  bool  $isByViewer
     * @param  string  $actorId
     * @param  string  $text
     * @param  string  $at
     * @param  Icon  $icon
     * @param  list<ChatMarkDetailData>  $details
     * @param  bool  $isBoundary
     * @param  DialogHeight  $dialogHeight
     * @param  bool  $isInline
     * @param  Option<string>  $href
     * @param  Option<string>  $groupLine
     * @param  Option<string>  $panelHref
     * @param  Option  $search
     * @return self
     */
    public static function ofMark(
        string $id,
        string $position,
        ChatAuthorData $author,
        bool $isByViewer,
        string $actorId,
        string $text,
        string $at,
        Icon $icon,
        array $details,
        bool $isBoundary,
        DialogHeight $dialogHeight,
        bool $isInline,
        Option $href,
        Option $groupLine,
        Option $panelHref,
        Option $search = new None(),
    ): self {
        $html = e($text);
        $shownIcon = new Some($icon);

        $replyTo = None::create();

        $type = ChatEntryType::Mark;

        return new self(
            $id,
            $position,
            $type,
            $actorId,
            $author,
            $isByViewer,
            $text,
            $html,
            $at,
            $shownIcon,
            $details,
            $replyTo,
            MessageDeliveryData::of(MessageDelivery::Read),
            [],
            None::create(),
            [],
            $isBoundary,
            [],
            new Some($dialogHeight),
            $isInline,
            $href,
            $groupLine,
            panelHref: $panelHref,
            search: $search,
        );
    }

    /**
     * The chat entry of a record, drawn as the card its domain makes.
     *
     * @param  string  $id
     * @param  string  $position
     * @param  ChatAuthorData  $author
     * @param  string  $actorId
     * @param  string  $at
     * @param  RecordCardData  $card
     * @param  Option<string>  $panelHref
     * @return self
     */
    public static function ofCard(
        string $id,
        string $position,
        ChatAuthorData $author,
        string $actorId,
        string $at,
        RecordCardData $card,
        Option $panelHref,
    ): self {
        $type = ChatEntryType::Card;

        return new self(
            $id,
            $position,
            $type,
            $actorId,
            $author,
            false,
            $card->title,
            e($card->title),
            $at,
            new Some($card->icon),
            [],
            None::create(),
            MessageDeliveryData::of(MessageDelivery::Read),
            [],
            new Some($card),
            panelHref: $panelHref,
        );
    }

    /**
     * The chat entry of a record that its own domain draws where it came up, with where what it is about opens beside the
     * chat.
     *
     * @param  string  $id
     * @param  string  $position
     * @param  ChatAuthorData  $author
     * @param  string  $actorId
     * @param  string  $at
     * @param  RecordMomentData  $moment
     * @param  Option<string>  $href
     * @return self
     */
    public static function ofMoment(
        string $id,
        string $position,
        ChatAuthorData $author,
        string $actorId,
        string $at,
        RecordMomentData $moment,
        Option $href,
    ): self {
        return new self(
            $id,
            $position,
            ChatEntryType::Moment,
            $actorId,
            $author,
            false,
            $moment->label,
            e($moment->label),
            $at,
            None::create(),
            [],
            None::create(),
            MessageDeliveryData::of(MessageDelivery::Read),
            [],
            None::create(),
            href: $href,
            moment: new Some($moment),
        );
    }

    /**
     * The chat entry of a box of messages between agents, with the start of its newest message.
     */
    public static function ofAgentMessage(
        string $id,
        string $position,
        string $actorId,
        ChatAuthorData $author,
        string $text,
        string $at,
        string $href,
        AgentMessageData $box,
    ): self {
        return new self(
            $id,
            $position,
            ChatEntryType::AgentMessage,
            $actorId,
            $author,
            false,
            $text,
            e($text),
            $at,
            None::create(),
            [],
            None::create(),
            MessageDeliveryData::of(MessageDelivery::Read),
            [],
            None::create(),
            href: new Some($href),
            agentMessage: new Some($box),
        );
    }
}
