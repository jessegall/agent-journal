<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Options\Option;
use Domain\Chat\Entries\Dto\ChatEntryPage;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Spatie\TypeScriptTransformer\Attributes\TypeScriptType;

/**
 * What changed among the newest entries of a chat since the page last read them: the entries made or changed since,
 * or all of them when the page could not say how far it held them, with the ids of every entry that still stands there.
 */
#[TypeScript]
final class ChatEntryChangesData extends JournalData
{
    /**
     * @param  string  $chatKey
     * @param  list<ChatEntryData>  $items  the entries made or changed since, the oldest first
     * @param  list<string>  $keptIds  every entry after the previous position; one shown there and not kept is gone
     * @param  Option<string>  $previousPosition  the position of the entry just before; none at the start of the chat
     * @param  string  $changeCursor  how far the page holds the chat now, which it sends back on the next read
     */
    public function __construct(
        public readonly string $chatKey,
        #[DataCollectionOf(ChatEntryData::class)]
        #[TypeScriptType('list<'.ChatEntryData::ANY_ENTRY.'>')]
        public readonly array $items,
        public readonly array $keptIds,
        public readonly Option $previousPosition,
        public readonly string $changeCursor,
    ) {}

    /**
     * The changes made from the newest page of the chat and the entries of its changed part.
     *
     * @param  string  $chatKey
     * @param  ChatEntryPage  $page
     * @param  list<ChatEntryData>  $items
     * @param  string  $changeCursor
     * @return self
     */
    public static function ofPage(string $chatKey, ChatEntryPage $page, array $items, string $changeCursor): self
    {
        $keptIds = $page->recordIds();
        $previousPosition = $page->previous->map(self::textOf(...));

        return new self($chatKey, $items, $keptIds, $previousPosition, $changeCursor);
    }

    /**
     * The position as the page holds it.
     */
    private static function textOf(ChronologicalPosition $position): string
    {
        return $position->toText();
    }
}
