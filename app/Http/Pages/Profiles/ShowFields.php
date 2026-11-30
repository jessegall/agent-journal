<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles;

use App\Http\Pages\Profiles\Show as ProfilePageData;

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

    public function finish(): ProfilePageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(ProfilePageData::class, 'shown');
        }

        return ProfilePageData::showing($this->shown);
    }
}
