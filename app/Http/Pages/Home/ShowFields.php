<?php

declare(strict_types=1);

namespace App\Http\Pages\Home;

use App\Http\Pages\Home\Show as HomePageData;

use App\Http\Components\Layout\LayoutTree;
use App\Web\Creation\Exceptions\MissingFields;

final class ShowFields
{
    private LayoutTree $shown;

    public function shown(LayoutTree $shown): self
    {
        $this->shown = $shown;

        return $this;
    }

    public function finish(): HomePageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(HomePageData::class, 'shown');
        }

        return HomePageData::showing($this->shown);
    }
}
