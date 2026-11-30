<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Revisions;

use Domain\Documents\Http\Pages\Revisions\Show as RevisionPageData;

use App\Http\Components\Layout\LayoutTree;
use App\Web\Creation\Exceptions\MissingFields;

final class ShowFields
{
    private LayoutTree $shown;

    public function shown(LayoutTree $shown): self
    {
        $this->shown = $shown;

        return $this;
    }

    public function finish(): RevisionPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(RevisionPageData::class, 'shown');
        }

        return RevisionPageData::showing($this->shown);
    }
}
