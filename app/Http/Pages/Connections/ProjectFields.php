<?php

declare(strict_types=1);

namespace App\Http\Pages\Connections;

use App\Http\Pages\Connections\Project as ProjectPageData;

use App\Support\Layout\DeclaredLayoutData;
use App\Web\Creation\Exceptions\MissingFields;

final class ProjectFields
{
    private DeclaredLayoutData $shown;

    public function shown(DeclaredLayoutData $shown): self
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
