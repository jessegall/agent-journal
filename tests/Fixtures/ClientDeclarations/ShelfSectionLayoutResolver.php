<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations;

use App\Declarations\SlotContext;
use App\Navigation\Contracts\SectionResolver;
use Tests\Fixtures\ClientDeclarations\Shelf\Http\Pages\ShelfLayoutPageData;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\Layout\LayoutPartData;

/**
 * A declared section's reader: one line of text.
 */
final readonly class ShelfSectionLayoutResolver implements SectionResolver
{
    public function read(SlotContext $context): ShelfLayoutPageData
    {
        return ShelfLayoutPageData::showing(LayoutTree::build()
            ->root(LayoutPartData::build()->asText()->key('lent')->value('Two books lent')->finish())
            ->finish());
    }
}
