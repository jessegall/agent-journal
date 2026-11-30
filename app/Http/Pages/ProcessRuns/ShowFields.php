<?php

declare(strict_types=1);

namespace App\Http\Pages\ProcessRuns;

use App\Http\Pages\ProcessRuns\Show as RunPageData;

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

    public function finish(): RunPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(RunPageData::class, 'shown');
        }

        return RunPageData::showing($this->shown);
    }
}
