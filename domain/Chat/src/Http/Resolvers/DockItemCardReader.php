<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Chat\Data\DockItemData;
use Domain\Chat\Data\DockItemPositionData;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Chat\Support\RecordCardAuthorReader;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Chat\Support\RecordPanelRegistry;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Arr;

/**
 * Reads the cards of docked items, each record's card read with the others of its type; an item without a card is left
 * out.
 */
#[Scoped]
final readonly class DockItemCardReader
{
    public function __construct(
        private RecordCardRegistry $cards,
        private RecordPanelRegistry $panels,
        private InboxesApi $inboxes,
        private RecordCardAuthorReader $cardAuthors,
        private ChatPolicy $policy,
    ) {}

    /**
     * The items in a chat that is there whose record shows a card, in their order, each with its card, its
     * chat and its actions; the actions are left out in a chat the viewer only reads along in.
     *
     * @param  array<int, DockItem>  $items
     * @return list<DockItemData>
     */
    public function itemsOf(array $items): array
    {
        $inboxIds = array_unique(array_map(self::inboxIdOf(...), $items));
        $filters = InboxFilters::all()->withMembers()->only(array_values($inboxIds));
        $chats = $this->inboxes->findMany($filters)->all();
        $chatItems = self::itemsIn($items, $chats);
        $references = array_map(self::referenceOf(...), $chatItems);
        $cards = $this->cards->cardsOf($references);
        $cardsByInbox = $this->cardAuthors->inInboxes($cards, $chats);
        $shownCards = Arr::map($cardsByInbox, $this->openingBeside(...));
        $writable = $this->policy->writableAmong(array_values($inboxIds));

        return self::withPositions($chatItems, self::shownItemsOf($chatItems, $chats, $shownCards, $writable));
    }

    /**
     * The shown items, each with the place its record has in its chat.
     *
     * @param  list<DockItem>  $items
     * @param  list<DockItemData>  $shown
     * @return list<DockItemData>
     */
    private static function withPositions(array $items, array $shown): array
    {
        if ($shown === []) {
            return $shown;
        }

        $positions = self::positionsOf(Arr::only(Arr::keyBy($items, 'id'), Arr::pluck($shown, 'key')));

        return array_map(
            static fn (DockItemData $item): DockItemData => Option::fromArraysValue($positions, $item->key)
                ->map($item->withPosition(...))
                ->getOrElse($item),
            $shown,
        );
    }

    /**
     * The place of each item whose record is marked in its chat, by the item's id.
     *
     * @param  array<string, DockItem>  $items
     * @return array<string, DockItemPositionData>
     */
    private static function positionsOf(array $items): array
    {
        $inboxIds = Arr::pluck($items, 'inbox_id');
        $marks = ChatMark::query()->forRecords(Arr::pluck($items, 'record'))->inInboxes($inboxIds)->summaries()->get();
        $positions = [];

        foreach ($items as $id => $item) {
            $ofItem = $marks->where('inbox_id', $item->inbox_id)
                ->filter(static fn (ChatMark $mark): bool => $mark->showsRecord($item->record));

            foreach ($ofItem as $mark) {
                $positions[$id] = DockItemPositionData::ofMark($mark);
            }
        }

        return $positions;
    }

    /**
     * The cards of a chat, each opening in its panel where its domain gives the record a tab there.
     *
     * @param  array<string, RecordCardData>  $cards
     * @param  string  $inboxId
     * @return array<string, RecordCardData>
     */
    private function openingBeside(array $cards, string $inboxId): array
    {
        return $this->panels->openingBeside($inboxId, $cards);
    }

    /**
     * The docked items whose record shows a card, in their order: each card's menu is the dock card's, which holds the
     * record's, and the card opens in the chat's panel where its domain gives the record a tab there.
     *
     * @param  list<DockItem>  $items
     * @param  array<string, InboxContract>  $chats
     * @param  array<string, array<string, RecordCardData>>  $cards
     * @param  list<string>  $writable  the chats the viewer may write in
     * @return list<DockItemData>
     */
    private static function shownItemsOf(array $items, array $chats, array $cards, array $writable): array
    {
        $shown = [];

        foreach ($items as $item) {
            $matchingCard = Option::fromArraysValue($cards, $item->inbox_id)
                ->flatMap(Option::fromArraysValue(?, $item->record));

            foreach ($matchingCard as $card) {
                $mayWrite = in_array($item->inbox_id, $writable, true);

                $shown[] = DockItemData::ofItem(
                    $item,
                    $chats[$item->inbox_id],
                    $card->withoutContextMenu(),
                    $mayWrite,
                );
            }
        }

        return $shown;
    }

    /**
     * The items docked in one of the chats.
     *
     * @param  array<int, DockItem>  $items
     * @param  array<string, InboxContract>  $chats
     * @return list<DockItem>
     */
    private static function itemsIn(array $items, array $chats): array
    {
        $kept = [];

        foreach ($items as $item) {
            if (array_key_exists($item->inbox_id, $chats)) {
                $kept[] = $item;
            }
        }

        return $kept;
    }

    /**
     * The id of the chat the item is docked in.
     */
    private static function inboxIdOf(DockItem $item): string
    {
        return $item->inbox_id;
    }

    /**
     * The record the item docks.
     */
    private static function referenceOf(DockItem $item): RecordReference
    {
        return RecordReference::fromText($item->record);
    }
}
