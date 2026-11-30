<?php

declare(strict_types=1);

namespace App\Http\Pages\Connections;

use App\Http\Pages\Connections\Project as ProjectPageData;

use App\Http\Components\Layout\LayoutTree;
use App\Web\Creation\Exceptions\MissingFields;

final class ProjectFields
{
    private LayoutTree $shown;

    public function shown(LayoutTree $shown): self
    {
        $this->shown = $shown;

        return $this;
    }

    public function finish(): ProjectPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(ProjectPageData::class, 'shown');
        }

        return ProjectPageData::showing($this->shown);
    }
}
