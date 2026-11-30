<?php

declare(strict_types=1);

namespace App\Http\Pages\Scripts;

use App\Http\Pages\Scripts\Show as ProfileScriptPageData;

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

    public function finish(): ProfileScriptPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(ProfileScriptPageData::class, 'shown');
        }

        return ProfileScriptPageData::showing($this->shown);
    }
}
