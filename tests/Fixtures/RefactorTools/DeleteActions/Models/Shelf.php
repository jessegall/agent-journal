<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\DeleteActions\Models;

use App\Http\Data\ListPageItemData;
use App\Http\Enums\Icon;
use App\Http\Pages\Contracts\ListedRecord;

/**
 * A listed shelf its domain can delete.
 */
final class Shelf implements ListedRecord
{
    public string $id = 'shelf-1';

    /**
     * The shelf as an item of its list.
     */
    public function toListItem(): ListPageItemData
    {
        return ListPageItemData::of($this->id, 'Shelf', Icon::Book, '/shelves');
    }
}
