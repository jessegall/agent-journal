<?php

declare(strict_types=1);

namespace App\Http\Pages\Scripts;

use App\Http\Pages\Scripts\Show as ProfileScriptPageData;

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

    public function finish(): ProfileScriptPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(ProfileScriptPageData::class, 'shown');
        }

        return ProfileScriptPageData::showing($this->shown);
    }
}
