<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects;

use App\Http\Pages\Projects\Index as ProjectsPageData;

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

    public function finish(): ProjectsPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(ProjectsPageData::class, 'shown');
        }

        return ProjectsPageData::showing($this->shown);
    }
}
