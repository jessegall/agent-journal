<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\SequenceRuns;

use Domain\Sequences\Http\Pages\SequenceRuns\Index as SequenceRunsPageData;

use App\Support\Layout\DeclaredLayoutData;
use App\Web\Creation\Exceptions\MissingFields;

final class IndexFields
{
    private DeclaredLayoutData $shown;

    public function shown(DeclaredLayoutData $shown): self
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
