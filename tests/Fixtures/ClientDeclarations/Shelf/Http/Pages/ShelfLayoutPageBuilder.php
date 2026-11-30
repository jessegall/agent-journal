<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Shelf\Http\Pages;

use App\Http\Components\Box\Enums\BoxStyle;
use App\Http\Components\Box\LayoutBox;
use App\Http\Components\Collection\Enums\CollectionStyle;
use App\Http\Components\Collection\LayoutCollection;
use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\Notice\Enums\NoticeStyle;
use App\Http\Components\Notice\LayoutNotice;
use App\Http\Components\Text\Enums\TextStyle;
use App\Http\Components\Text\LayoutText;
use App\Web\Creation\Contracts\ContextPageBuilder;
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
                LayoutBox::build()
                ->key('shelf')
                ->style(BoxStyle::Stack)
                ->children(
                    LayoutText::build()->key('title')->text('Shelf')->style(TextStyle::Heading)->finish(),
                    LayoutCollection::build()
                    ->key('books')
                    ->style(CollectionStyle::List)
                    ->rows(
                        [
                            LayoutRowData::build()->key('book-1')->label('Dune')->value('read')->finish(),
                            LayoutRowData::build()->key('book-2')->label('Emma')->value('unread')->finish(),
                        ],
                    )
                    ->finish(),
                    LayoutNotice::build()
                    ->key('none-lent')
                    ->style(NoticeStyle::Empty)
                    ->title('No book is lent out')
                    ->finish(),
                )
                ->finish(),
            )
            ->finish();
    }
}
