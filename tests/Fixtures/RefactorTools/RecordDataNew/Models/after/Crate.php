<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RecordDataNew\Models;

use App\Http\Data\ListPageItemData;
use App\Http\Pages\Contracts\ListedRecord;
use Override;
use Tests\Fixtures\RefactorTools\RecordDataNew\Data\CrateListItemData;

/**
 * A crate that builds its own list item.
 */
final class Crate implements ListedRecord
{
    public string $id = 'crate-1';

    public string $name = 'Apples';

    /**
     * A crate never changes.
     */
    #[Override]
    public static function invalidatedBy(): array
    {
        return [];
    }

    /**
     * The crate as an item of its list.
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return CrateListItemData::from($this);
    }
}
