<?php

declare(strict_types=1);

namespace App\Http\Pages\ProcessRuns;

use App\Http\Pages\ProcessRuns\Outcome as RunOutcomePageData;

use App\Http\Components\Layout\LayoutTree;
use App\Web\Creation\Exceptions\MissingFields;

final class OutcomeFields
{
    private LayoutTree $shown;

    public function shown(LayoutTree $shown): self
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
