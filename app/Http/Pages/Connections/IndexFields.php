<?php

declare(strict_types=1);

namespace App\Http\Pages\Connections;

use App\Http\Pages\Connections\Index as ConnectedProjectsPageData;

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

    public function finish(): ConnectedProjectsPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(ConnectedProjectsPageData::class, 'shown');
        }

        return ConnectedProjectsPageData::showing($this->shown);
    }
}
