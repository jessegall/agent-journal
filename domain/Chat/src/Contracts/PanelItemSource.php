<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Http\Data\PanelItemData;

/**
 * The records of the model its ForRecord names as the items of their tab beside a chat.
 */
interface PanelItemSource
{
    /**
     * The records with these ids as items, in the order they stand within their group; a record that is gone has none.
     *
     * @param  list<string>  $recordIds
     * @return list<PanelItemData>
     */
    public function itemsOf(array $recordIds): array;
}
