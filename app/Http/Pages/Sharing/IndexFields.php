<?php

declare(strict_types=1);

namespace App\Http\Pages\Sharing;

use App\Http\Pages\Sharing\Index as ShareListPageData;

use App\Http\Components\Layout\LayoutTree;
use App\Web\Creation\Exceptions\MissingFields;

final class IndexFields
{
    private LayoutTree $shown;

    public function shown(LayoutTree $shown): self
    {
        $this->shown = $shown;

        return $this;
    }

    public function finish(): ShareListPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(ShareListPageData::class, 'shown');
        }

        return ShareListPageData::showing($this->shown);
    }
}
