<?php

declare(strict_types=1);

namespace App\Http\Pages\Activity;

use App\Http\Pages\Activity\Show as ActivityPageData;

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

    public function finish(): ActivityPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(ActivityPageData::class, 'shown');
        }

        return ActivityPageData::showing($this->shown);
    }
}
