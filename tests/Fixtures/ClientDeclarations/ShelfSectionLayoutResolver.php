<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations;

use App\Declarations\SlotContext;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\Text\LayoutText;
use App\Navigation\Contracts\SectionResolver;
use Tests\Fixtures\ClientDeclarations\Shelf\Http\Pages\ShelfLayoutPageData;

/**
 * A declared section's reader: one line of text.
 */
final readonly class ShelfSectionLayoutResolver implements SectionResolver
{
    public function read(SlotContext $context): ShelfLayoutPageData
    {
        return ShelfLayoutPageData::showing(LayoutTree::build()
            ->root(LayoutText::build()->key('lent')->text('Two books lent')->finish())
            ->finish());
    }
}
