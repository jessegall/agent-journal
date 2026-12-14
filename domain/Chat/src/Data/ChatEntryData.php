<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\Contextual;
use App\Engine\Data\JournalData;
use App\Engine\Domains\ChronologicalPosition;
use App\Enums\Icon;
use App\Http\Data\RecordCardData;
use App\Http\Data\TextBlockData;
use App\Http\Support\SafeMarkdown;
use Domain\Chat\Enums\ChatEntryType;
use Domain\Chat\Enums\MessageDelivery;
use Domain\Chat\Http\Menus\MarkMenu;
use Domain\Chat\Http\Menus\MessageMenu;
use Domain\Core\Inboxes\Models\Message;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One entry of a chat as the chat page draws it: a message or a mark, who wrote it, whether the viewer did, its text
 * as written and as HTML, and its moment.
 */
#[TypeScript]
final class ChatEntryData extends JournalData implements Contextual
{
    /**
     * The mark of the entry's menu: its message or its mark; none for a card.
     */
    #[Computed]
    public string|null $contextMenu {
        get => match ($this->type) {
            ChatEntryType::Message => MessageMenu::KEY.'/'.$this->id,
            ChatEntryType::Mark => MarkMenu::KEY.'/'.$this->id,
            ChatEntryType::Card => null,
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
     * @param  list<ChatShellSegmentData>  $segments  the timed segments of a shell call's mark; none for any other entry
     * @param  string  $position  its place in the chat, a text that sorts as the entries do
     * @param  ChatEntryType  $type
     * @param  string  $actorId
     * @param  ChatAuthorData  $author
     * @param  bool  $isByViewer
     * @param  string  $text
     * @param  string  $html
     * @param  string  $at
     * @param  list<TextBlockData>  $textBlocks  the parts of a message's text when it holds a code block; none otherwise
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
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $icon,
        #[DataCollectionOf(ChatMarkDetailData::class)]
        public readonly array $details,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $replyTo,
        public readonly MessageDeliveryData $delivery,
        #[DataCollectionOf(ChatAttachmentData::class)]
        public readonly array $attachments,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $card,
        #[DataCollectionOf(ChatReactionData::class)]
        public readonly array $reactions = [],
        #[DataCollectionOf(ChatShellSegmentData::class)]
        public readonly array $segments = [],
        #[DataCollectionOf(TextBlockData::class)]
        public readonly array $textBlocks = [],
    ) {}

    /**
     * The entry of a message, its Markdown text drawn as safe HTML.
     *
     * @param  Message  $message
     * @param  ChatAuthorData  $author
     * @param  bool  $isByViewer
     * @param  Option<ChatReplyData>  $replyTo
     * @param  MessageDelivery  $delivery
     * @param  list<ChatAttachmentData>  $attachments
     * @param  list<ChatReactionData>  $reactions
     * @return self
     */
    public static function ofMessage(
        Message $message,
        ChatAuthorData $author,
        bool $isByViewer,
        Option $replyTo,
        MessageDelivery $delivery,
        array $attachments,
        array $reactions,
    ): self {
        $html = SafeMarkdown::htmlOf($message->body);
        $textBlocks = TextBlockData::listOf($message->body, $message->id);
        $at = $message->created_at->toIso8601String();
        $position = ChronologicalPosition::of($message)->toText();

        $shownDelivery = MessageDeliveryData::of($delivery);

        return new self(
            $message->id,
            $position,
            ChatEntryType::Message,
            $message->actor_id,
            $author,
            $isByViewer,
            $message->body,
            $html,
            $at,
            None::create(),
            [],
            $replyTo,
            $shownDelivery,
            $attachments,
            None::create(),
            $reactions,
            [],
            $textBlocks,
        );
    }

    /**
     * The chat entry of a mark: its line, icon and details, and the timed segments of a shell call's mark.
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
     * @param  list<ChatShellSegmentData>  $segments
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
        array $segments,
    ): self {
        $html = e($text);
        $shownIcon = new Some($icon);

        $replyTo = None::create();

        $type = ChatEntryType::Mark;

        $delivery = MessageDeliveryData::of(MessageDelivery::Read);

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
            $delivery,
            [],
            None::create(),
            [],
            $segments,
        );
    }

    /**
     * The chat entry of a record, drawn as the card its domain makes.
     */
    public static function ofCard(
        string $id,
        string $position,
        ChatAuthorData $author,
        string $actorId,
        string $at,
        RecordCardData $card,
    ): self {
        $type = ChatEntryType::Card;
        $html = e($card->title);
        $icon = new Some($card->icon);
        $shownCard = new Some($card);

        $replyTo = None::create();

        $delivery = MessageDeliveryData::of(MessageDelivery::Read);

        return new self(
            $id,
            $position,
            $type,
            $actorId,
            $author,
            false,
            $card->title,
            $html,
            $at,
            $icon,
            [],
            $replyTo,
            $delivery,
            [],
            $shownCard,
        );
    }
}
