<?php

declare(strict_types=1);

namespace App\Http\Pages\ProcessRuns;

use App\Http\Pages\ProcessRuns\Index as RunListPageData;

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

    public function finish(): RunListPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(RunListPageData::class, 'shown');
        }

        return RunListPageData::showing($this->shown);
    }
}
