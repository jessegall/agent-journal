<?php

declare(strict_types=1);

namespace App\Http\Pages\Home;

use App\Http\Pages\Home\Show as HomePageData;

use App\Support\Layout\DeclaredLayoutData;
use App\Web\Creation\Exceptions\MissingFields;

final class ShowFields
{
    private DeclaredLayoutData $shown;

    public function shown(DeclaredLayoutData $shown): self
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
