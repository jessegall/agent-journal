<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles;

use App\Http\Pages\Profiles\Show as ProfilePageData;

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

    public function finish(): ProfilePageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(ProfilePageData::class, 'shown');
        }

        return ProfilePageData::showing($this->shown);
    }
}
