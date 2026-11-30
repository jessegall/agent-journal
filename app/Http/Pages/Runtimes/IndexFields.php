<?php

declare(strict_types=1);

namespace App\Http\Pages\Runtimes;

use App\Http\Pages\Runtimes\Index as RuntimeStatusPageData;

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

    public function finish(): RuntimeStatusPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(RuntimeStatusPageData::class, 'shown');
        }

        return RuntimeStatusPageData::showing($this->shown);
    }
}
