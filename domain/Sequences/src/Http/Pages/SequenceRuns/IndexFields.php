<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\SequenceRuns;

use Domain\Sequences\Http\Pages\SequenceRuns\Index as SequenceRunsPageData;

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

    public function finish(): SequenceRunsPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(SequenceRunsPageData::class, 'shown');
        }

        return SequenceRunsPageData::showing($this->shown);
    }
}
