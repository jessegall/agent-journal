<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Http\Enums\Icon;
use App\Http\Support\SafeMarkdown;
use Domain\Chat\Enums\ChatEntryType;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One entry of a chat as the chat page draws it: a message or a mark, who wrote it, whether the viewer did, its text
 * as written and as HTML, and its moment.
 */
#[TypeScript]
final class ChatEntryData extends Data
{
    /**
     * @param  Option<Icon>  $icon  the icon of a mark; none for a message
     * @param  list<ChatMarkDetailData>  $details
     * @param  Option<ChatReplyData>  $replyTo  the message a message answers; none for a mark or a first word
     * @param  bool  $isRead  whether every other member of the chat has read the message; true for a mark
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly ChatEntryType $type,
        #[Ulid]
        public readonly string $actorId,
        public readonly ChatAuthorData $author,
        public readonly bool $isOwn,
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
    ) {}

    /**
     * The entry of a message, its Markdown text drawn as safe HTML.
     *
     * @param  Option<ChatReplyData>  $replyTo
     */
    public static function ofMessage(
        string $id,
        ChatAuthorData $author,
        bool $isOwn,
        string $actorId,
        string $text,
        string $at,
        Option $replyTo,
        bool $isRead,
    ): self {
        $html = SafeMarkdown::htmlOf($text);
        $icon = None::create();

        $type = ChatEntryType::Message;

        return new self($id, $type, $actorId, $author, $isOwn, $text, $html, $at, $icon, [], $replyTo, $isRead);
    }

    /**
     * The entry of a mark, with its icon.
     */
    /**
     * The chat entry of a mark: its line, icon and details.
     *
     * @param  list<ChatMarkDetailData>  $details
     */
    public static function ofMark(
        string $id,
        ChatAuthorData $author,
        bool $isOwn,
        string $actorId,
        string $text,
        string $at,
        Icon $icon,
        array $details,
    ): self {
        $html = e($text);
        $shownIcon = new Some($icon);

        $replyTo = None::create();

        $type = ChatEntryType::Mark;

        return new self($id, $type, $actorId, $author, $isOwn, $text, $html, $at, $shownIcon, $details, $replyTo, true);
    }
}
