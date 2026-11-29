<?php

declare(strict_types=1);

namespace App\Http\Pages;

use App\Support\Layout\DeclaredLayoutData;
use App\Web\Creation\Exceptions\MissingFields;

final class FilePageDataFields
{
    private DeclaredLayoutData $shown;

    public function shown(DeclaredLayoutData $shown): self
    {
        $this->shown = $shown;

        return $this;
    }

    public function finish(): FilePageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(FilePageData::class, 'shown');
        }

        return new FilePageData(shown: $this->shown);
    }
}
