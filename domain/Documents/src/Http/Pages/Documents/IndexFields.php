<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents;

use Domain\Documents\Http\Pages\Documents\Index as LibraryPageData;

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

    public function finish(): LibraryPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(LibraryPageData::class, 'shown');
        }

        return LibraryPageData::showing($this->shown);
    }
}
