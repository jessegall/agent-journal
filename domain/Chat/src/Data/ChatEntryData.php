<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Http\Enums\Icon;
use Domain\Chat\Enums\ChatEntryType;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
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
    ) {}

    /**
     * The entry of a message, its Markdown text drawn as safe HTML.
     */
    public static function ofMessage(
        string $id,
        ChatAuthorData $author,
        bool $isOwn,
        string $actorId,
        string $text,
        string $at,
    ): self {
        $html = self::htmlOf($text);
        $icon = None::create();

        return new self($id, ChatEntryType::Message, $actorId, $author, $isOwn, $text, $html, $at, $icon);
    }

    /**
     * The entry of a mark, with its icon.
     */
    public static function ofMark(
        string $id,
        ChatAuthorData $author,
        bool $isOwn,
        string $actorId,
        string $text,
        string $at,
        Icon $icon,
    ): self {
        $html = e($text);
        $shownIcon = new Some($icon);

        return new self($id, ChatEntryType::Mark, $actorId, $author, $isOwn, $text, $html, $at, $shownIcon);
    }

    /**
     * The Markdown text as HTML, with any HTML it holds escaped and unsafe links left out.
     */
    private static function htmlOf(string $text): string
    {
        return (string) str($text)->markdown([
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
        ]);
    }
}
