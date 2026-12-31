<?php

declare (strict_types=1);
namespace Tests\Fixtures\RefactorTools\RecordDataNew\Data;

use App\Http\Data\ListPageItemData;
use Tests\Fixtures\RefactorTools\RecordDataNew\Models\Crate;
use App\Enums\Icon;
/**
 * A crate as an item of its list, built from the model.
 */
final class CrateListItemData extends ListPageItemData
{
    /**
     * The crate as an item of its list.
     */
    public static function fromCrate(Crate $crate): ListPageItemData
    {
        $line = $crate->name;
        return self::atRoute($crate->id, $crate->name, Icon::Book, 'crates.show')->withLine($line);
    }
}
