<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\SequenceRuns;

use Domain\Sequences\Http\Pages\SequenceRuns\Show as SequenceRunPageData;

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

    public function finish(): SequenceRunPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(SequenceRunPageData::class, 'shown');
        }

        return SequenceRunPageData::showing($this->shown);
    }
}
