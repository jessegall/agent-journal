<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Shelf\Http\Pages;

use App\Http\Components\Layout\LayoutTree;
use App\Web\Creation\Exceptions\MissingFields;

final class ShelfLayoutPageDataFields
{
    private LayoutTree $shown;

    public function shown(LayoutTree $shown): self
    {
        $this->shown = $shown;

        return $this;
    }

    public function finish(): ShelfLayoutPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(ShelfLayoutPageData::class, 'shown');
        }

        return ShelfLayoutPageData::showing($this->shown);
    }
}
