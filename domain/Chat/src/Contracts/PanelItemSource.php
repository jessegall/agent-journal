<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Options\Option;
use App\Http\Data\PanelItemData;
use App\Http\Data\ReaderStateData;
use App\Http\Support\PanelListEntry;

/**
 * The records of the model its ForRecord names as the items of their tab beside a chat.
 */
interface PanelItemSource
{
    /**
     * Where the records with these ids stand in the list, in the order they stand within their group, read with only the
     * columns their items show; a record that is gone has none.
     *
     * @param  list<string>  $recordIds
     * @return list<PanelListEntry>
     */
    public function entriesOf(array $recordIds): array;

    /**
     * The records with these ids as items, in the order they stand within their group; a record that is gone has none.
     *
     * @param  list<string>  $recordIds
     * @return list<PanelItemData>
     */
    public function itemsOf(array $recordIds): array;

    /**
     * The state of the record as the badge of its reader names it; none for a record without one.
     *
     * @param  string  $recordId
     * @return Option<ReaderStateData>
     */
    public function readerStateOf(string $recordId): Option;
}
