<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Shelf\Http\Pages;

use App\Web\Creation\Contracts\ContextPageBuilder;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\Layout\LayoutPartData;
use App\Http\Components\Collection\LayoutRowData;
use App\Web\Creation\SurfaceContext;

/**
 * A declared page's reader: a header, a list of two books and an empty notice.
 */
final readonly class ShelfLayoutPageBuilder implements ContextPageBuilder
{
    public function build(SurfaceContext $context): ShelfLayoutPageData
    {
        return ShelfLayoutPageData::build()->shown($this->layout())->finish();
    }

    private function layout(): LayoutTree
    {
        return LayoutTree::build()
            ->root(
                LayoutPartData::build()
                ->asBox()
                ->key('shelf')
                ->style('stack')
                ->children(
                    LayoutPartData::build()->asText()->key('title')->value('Shelf')->style('heading')->finish(),
                    LayoutPartData::build()
                    ->asCollection()
                    ->key('books')
                    ->style('list')
                    ->rows(
                        [
                            LayoutRowData::build()->key('book-1')->label('Dune')->value('read')->finish(),
                            LayoutRowData::build()->key('book-2')->label('Emma')->value('unread')->finish(),
                        ],
                    )
                    ->finish(),
                    LayoutPartData::build()
                    ->asNotice()
                    ->key('none-lent')
                    ->style('empty')
                    ->title('No book is lent out')
                    ->finish(),
                )
                ->finish(),
            )
            ->finish();
    }
}
