<?php

declare(strict_types=1);

namespace App\Http\Layouts;

use App\Http\Data\GalleryTileData;
use App\Http\Data\ListPageItemData;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * The page object every gallery page extends: a list page whose items are tiles, each with a small preview of its file,
 * drawn as a grid beside the record a tile opens, or as the plain list when the viewer chooses it.
 *
 * @template TModel of Model
 *
 * @extends ListPageLayout<TModel>
 */
abstract class GalleryPageLayout extends ListPageLayout
{
    private const string COMPONENT = 'gallery/Index';

    /**
     * The one page file every gallery page is drawn by.
     */
    #[Override]
    public function component(): string
    {
        return self::COMPONENT;
    }

    /**
     * How the records of one page show as tiles of the grid, made together so what they share is read once.
     *
     * @param  list<TModel>  $records
     * @return list<GalleryTileData>
     */
    abstract protected function tilesOf(array $records): array;

    /**
     * A record's item is its tile, which the plain list draws as a row.
     *
     * @param  list<TModel>  $records
     * @return list<ListPageItemData>
     */
    #[Override]
    final protected function itemsOf(array $records): array
    {
        return $this->tilesOf($records);
    }
}
