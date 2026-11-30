<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles;

use App\Http\Pages\Profiles\Index as ProfilesPageData;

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

    public function finish(): ProfilesPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(ProfilesPageData::class, 'shown');
        }

        return ProfilesPageData::showing($this->shown);
    }
}
