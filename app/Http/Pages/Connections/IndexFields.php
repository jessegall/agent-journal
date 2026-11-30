<?php

declare(strict_types=1);

namespace App\Http\Pages\Connections;

use App\Http\Pages\Connections\Index as ConnectedProjectsPageData;

use App\Support\Layout\DeclaredLayoutData;
use App\Web\Creation\Exceptions\MissingFields;

final class IndexFields
{
    private DeclaredLayoutData $shown;

    public function shown(DeclaredLayoutData $shown): self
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
