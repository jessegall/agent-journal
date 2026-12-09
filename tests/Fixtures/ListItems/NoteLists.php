<?php

declare(strict_types=1);

namespace Tests\Fixtures\ListItems;

use App\Http\Attributes\DataResolver;

/**
 * A page holding list items under a row name, one whose resolver is not named for items, and one named right.
 */
final class NoteListPage
{
    public function __construct(
        #[DataCollectionOf(NoteListItemData::class)]
        public array $records,
        #[DataCollectionOf(NoteListItemData::class), DataResolver(NotesDataResolver::class)]
        public array $noteItems,
        #[DataCollectionOf(NoteListItemData::class), Resolver(NoteListItemsDataResolver::class)]
        public array $items,
        #[DataCollectionOf(NoteData::class)]
        public array $notes,
    ) {}
}
