<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans;

use Domain\Plans\Http\Pages\Plans\Phase as PhasePageData;

use App\Support\Layout\DeclaredLayoutData;
use App\Web\Creation\Exceptions\MissingFields;

final class PhaseFields
{
    private DeclaredLayoutData $shown;

    public function shown(DeclaredLayoutData $shown): self
    {
        $this->shown = $shown;

        return $this;
    }

    public function finish(): PhasePageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(PhasePageData::class, 'shown');
        }

        return PhasePageData::showing($this->shown);
    }
}
