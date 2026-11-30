<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans;

use Domain\Plans\Http\Pages\Plans\Task as PlanTaskPageData;

use App\Support\Layout\DeclaredLayoutData;
use App\Web\Creation\Exceptions\MissingFields;

final class TaskFields
{
    private DeclaredLayoutData $shown;

    public function shown(DeclaredLayoutData $shown): self
    {
        $this->shown = $shown;

        return $this;
    }

    public function finish(): PlanTaskPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(PlanTaskPageData::class, 'shown');
        }

        return PlanTaskPageData::showing($this->shown);
    }
}
