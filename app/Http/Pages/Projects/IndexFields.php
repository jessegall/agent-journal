<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects;

use App\Http\Pages\Projects\Index as ProjectsPageData;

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

    public function finish(): ProjectsPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(ProjectsPageData::class, 'shown');
        }

        return ProjectsPageData::showing($this->shown);
    }
}
