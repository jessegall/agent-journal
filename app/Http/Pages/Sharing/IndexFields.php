<?php

declare(strict_types=1);

namespace App\Http\Pages\Sharing;

use App\Http\Pages\Sharing\Index as ShareListPageData;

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

    public function finish(): ShareListPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(ShareListPageData::class, 'shown');
        }

        return ShareListPageData::showing($this->shown);
    }
}
