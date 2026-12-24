<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\Contracts\ScrollMetadataProvider;
use Domain\Chat\Entries\ChatEntryCursor;
use Domain\Chat\Entries\Dto\ChatEntryPage;
use Inertia\ProvidesScrollMetadata;
use Inertia\ScrollMetadata;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Spatie\TypeScriptTransformer\Attributes\TypeScriptType;

/**
 * A row of a chat's entries in their order, without a gap: the entry just before it, and whether it reaches the newest.
 */
#[TypeScript]
final class ChatEntryListData extends JournalData implements ScrollMetadataProvider
{
    /**
     * The query value that requests another page.
     */
    public const string PAGE_NAME = 'entries';

    private const string FIRST_PAGE = 'first';

    /**
     * @param  string  $chatKey
     * @param  list<ChatEntryData>  $items
     * @param  Option<string>  $previousPosition  the position of the entry just before; null at the start of the chat
     * @param  bool  $isAtEnd
     * @param  Option<string>  $firstPosition  where the page begins, also when its first entry is gone since
     * @param  Option<string>  $lastPosition  where the page ends, also when its last entry is gone since
     * @param  string  $changeCursor  how far the page holds the chat, sent back to read what changed since
     * @param  Option<string>  $firstUnreadKey  the first message the viewer had not read when it opened the chat with this page
     */
    public function __construct(
        public readonly string $chatKey,
        #[DataCollectionOf(ChatEntryData::class)]
        #[TypeScriptType('list<'.ChatEntryData::ANY_ENTRY.'>')]
        public readonly array $items,
        public readonly Option $previousPosition,
        public readonly bool $isAtEnd,
        #[Hidden]
        public readonly Option $firstPosition,
        #[Hidden]
        public readonly Option $lastPosition,
        public readonly string $changeCursor,
        public readonly Option $firstUnreadKey = new None(),
    ) {}

    /**
     * The entries made from a page of the chat.
     *
     * @param  string  $chatKey
     * @param  ChatEntryPage  $page
     * @param  list<ChatEntryData>  $items
     * @param  string  $changeCursor
     * @return self
     */
    public static function ofPage(string $chatKey, ChatEntryPage $page, array $items, string $changeCursor): self
    {
        $previousPosition = $page->previous->map(self::textOf(...));
        $firstPosition = $page->firstPosition()->map(self::textOf(...));
        $lastPosition = $page->lastPosition()->map(self::textOf(...));

        return new self(
            $chatKey,
            $items,
            $previousPosition,
            ! $page->hasNewer,
            $firstPosition,
            $lastPosition,
            $changeCursor,
        );
    }

    /**
     * The same entries, with the message the chat opens at.
     */
    public function openedAt(string $messageId): self
    {
        return clone ($this, ['firstUnreadKey' => new Some($messageId)]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function scroll(): ProvidesScrollMetadata
    {
        $older = $this->cursorToOlder()->getOrElse(null);
        $newer = $this->cursorToNewer()->getOrElse(null);

        return new ScrollMetadata(self::PAGE_NAME, $older, $newer, self::FIRST_PAGE);
    }

    /**
     * The cursor to the entries before the first one; none at the start of the chat.
     *
     * @return Option<string>
     */
    private function cursorToOlder(): Option
    {
        return $this->firstPosition
            ->filter(fn (): bool => $this->previousPosition->isDefined())
            ->map(ChatEntryCursor::olderThan(...));
    }

    /**
     * The cursor to the entries after the last one; none at the end of the chat.
     *
     * @return Option<string>
     */
    private function cursorToNewer(): Option
    {
        return $this->lastPosition
            ->filterNot(fn (): bool => $this->isAtEnd)
            ->map(ChatEntryCursor::newerThan(...));
    }

    /**
     * The position as a cursor holds it.
     */
    private static function textOf(ChronologicalPosition $position): string
    {
        return $position->toText();
    }
}
