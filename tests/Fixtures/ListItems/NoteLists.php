<?php

declare(strict_types=1);

namespace Tests\Fixtures\ListItems;

/**
 * A page holding list items under a row name, one whose resolver is not named for items, and one named right.
 */
final class NoteListPage
{
    public function __construct(
        #[DataCollectionOf(NoteListItemData::class)]
        public array $records,
        #[DataCollectionOf(NoteListItemData::class), ResolvedBy(NotesResolver::class)]
        public array $noteItems,
        #[DataCollectionOf(NoteListItemData::class), Resolver(NoteListItemsResolver::class)]
        public array $items,
        #[DataCollectionOf(NoteData::class)]
        public array $notes,
    ) {}
}
