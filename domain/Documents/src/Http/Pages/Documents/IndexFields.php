<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents;

use App\Http\Components\Layout\LayoutTree;
use App\Web\Creation\Exceptions\MissingFields;
use Domain\Documents\Http\Pages\Documents\Index as LibraryPageData;

final class IndexFields
{
    private LayoutTree $shown;

    public function shown(LayoutTree $shown): self
    {
        $this->shown = $shown;

        return $this;
    }

    public function finish(): LibraryPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(LibraryPageData::class, 'shown');
        }

        return LibraryPageData::showing($this->shown);
    }
}
