<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages;

use App\Support\Layout\DeclaredLayoutData;
use App\Web\Creation\Exceptions\MissingFields;

final class PhasePageDataFields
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

        return new PhasePageData(shown: $this->shown);
    }
}
