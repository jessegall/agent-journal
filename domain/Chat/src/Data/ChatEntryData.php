<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Http\Enums\Icon;
use App\Http\Support\SafeMarkdown;
use Domain\Chat\Enums\ChatEntryType;
use Domain\Core\Inboxes\Models\Message;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One entry of a chat as the chat page draws it: a message or a mark, who wrote it, whether the viewer did, its text
 * as written and as HTML, and its moment.
 */
#[TypeScript]
final class ChatEntryData extends JournalData
{
    /**
     * @param  Option<Icon>  $icon  the icon of a mark; none for a message
     * @param  list<ChatMarkDetailData>  $details
     * @param  Option<ChatReplyData>  $replyTo  the message a message answers; none for a mark or a first word
     * @param  bool  $isRead  whether every other member of the chat has read the message; true for a mark
     * @param  list<ChatAttachmentData>  $attachments  the files given with a message; none for a mark
     * @param  Option<ChatQuestionData>  $question  the question a question entry shows; none for any other entry
     * @param  list<ChatReactionData>  $reactions  the reactions under a message; none for any other entry
     * @param  list<ChatShellSegmentData>  $segments  the timed segments of a shell call's mark; none for any other entry
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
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
        public readonly bool $isRead,
        #[DataCollectionOf(ChatAttachmentData::class)]
        public readonly array $attachments,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $question,
        #[DataCollectionOf(ChatReactionData::class)]
        public readonly array $reactions = [],
        #[DataCollectionOf(ChatShellSegmentData::class)]
        public readonly array $segments = [],
    ) {}

    /**
     * The entry of a message, its Markdown text drawn as safe HTML.
     *
     * @param  Option<ChatReplyData>  $replyTo
     * @param  list<ChatAttachmentData>  $attachments
     * @param  list<ChatReactionData>  $reactions
     * @return self
     */
    public static function ofMessage(
        Message $message,
        ChatAuthorData $author,
        bool $isByViewer,
        Option $replyTo,
        bool $isRead,
        array $attachments,
        array $reactions,
    ): self {
        $html = SafeMarkdown::htmlOf($message->body);
        $at = $message->created_at->toIso8601String();
        $icon = None::create();
        $type = ChatEntryType::Message;
        $body = $message->body;
        $actorId = $message->actor_id;

        $id = $message->id;

        return new self(
            $id,
            $type,
            $actorId,
            $author,
            $isByViewer,
            $body,
            $html,
            $at,
            $icon,
            [],
            $replyTo,
            $isRead,
            $attachments,
            None::create(),
            $reactions,
        );
    }

    /**
     * The chat entry of a mark: its line, icon and details, and the timed segments of a shell call's mark.
     *
     * @param  list<ChatMarkDetailData>  $details
     * @param  list<ChatShellSegmentData>  $segments
     * @return self
     */
    public static function ofMark(
        string $id,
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

        return new self(
            $id,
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
            true,
            [],
            None::create(),
            [],
            $segments,
        );
    }

    /**
     * The chat entry of a question an agent asked, drawn as its card.
     */
    public static function ofQuestion(
        string $id,
        ChatAuthorData $author,
        string $actorId,
        string $at,
        ChatQuestionData $question,
    ): self {
        $type = ChatEntryType::Question;
        $text = $question->title;
        $html = e($text);
        $icon = new Some(Icon::Question);
        $shownQuestion = new Some($question);

        $replyTo = None::create();

        return new self(
            $id,
            $type,
            $actorId,
            $author,
            false,
            $text,
            $html,
            $at,
            $icon,
            [],
            $replyTo,
            true,
            [],
            $shownQuestion,
        );
    }
}
