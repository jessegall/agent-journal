<?php

declare(strict_types=1);

namespace App\Http\Layouts;

use App\Http\Data\GalleryTileData;
use App\Http\Data\ListPageItemData;
use App\Http\Menus\Actions\StoredChoiceMenuActionData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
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
     * The name the browser keeps the viewer's choice of the grid or the list under, as the gallery page reads it.
     */
    private const string VIEW_CHOICE = 'gallery-view';

    /**
     * The one page file every gallery page is drawn by.
     */
    #[Override]
    public function component(): string
    {
        return self::COMPONENT;
    }

    /**
     * The grid and the list to choose between, then the groups of every list page.
     */
    #[Override]
    public function menuGroups(): array
    {
        $grid = StoredChoiceMenuActionData::from(['name' => self::VIEW_CHOICE, 'choice' => 'grid']);
        $list = StoredChoiceMenuActionData::from(['name' => self::VIEW_CHOICE, 'choice' => 'list']);

        $views = MenuGroupData::items('gallery-views', [
            MenuItemData::action('grid', __('core.http.layouts.gallery_page_layout.grid'), $grid),
            MenuItemData::action('list', __('core.http.layouts.gallery_page_layout.list'), $list),
        ]);

        return [
            $views,
            ...parent::menuGroups(),
        ];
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
