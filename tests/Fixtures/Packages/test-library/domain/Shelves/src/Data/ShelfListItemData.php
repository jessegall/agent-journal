<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Shelves\Data;

use Acme\TestLibrary\Shelves\Models\Shelf;
use App\Engine\Data\ExtensionIcon;
use App\Http\Data\ListPageItemData;

/**
 * A shelf as an item of its list.
 */
final class ShelfListItemData extends ListPageItemData
{
    /**
     * The title, leading to the list.
     */
    public static function fromShelf(Shelf $shelf): ListPageItemData
    {
        $icon = new ExtensionIcon('test-library:shelf');

        return self::atRoute($shelf->id, $shelf->title, $icon, 'test-library.shelves');
    }
}
