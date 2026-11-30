<?php

declare(strict_types=1);

namespace App\Http\Pages\ProcessRuns;

use App\Http\Pages\ProcessRuns\Outcome as RunOutcomePageData;

use App\Support\Layout\DeclaredLayoutData;
use App\Web\Creation\Exceptions\MissingFields;

final class OutcomeFields
{
    private DeclaredLayoutData $shown;

    public function shown(DeclaredLayoutData $shown): self
    {
        $this->shown = $shown;

        return $this;
    }

    public function finish(): RunOutcomePageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(RunOutcomePageData::class, 'shown');
        }

        return RunOutcomePageData::showing($this->shown);
    }
}
