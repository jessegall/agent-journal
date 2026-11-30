<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans;

use App\Http\Components\Layout\LayoutTree;
use App\Web\Creation\Exceptions\MissingFields;
use Domain\Plans\Http\Pages\Plans\Show as PlanPageData;

final class ShowFields
{
    private LayoutTree $shown;

    public function shown(LayoutTree $shown): self
    {
        $this->shown = $shown;

        return $this;
    }

    public function finish(): PlanPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(PlanPageData::class, 'shown');
        }

        return PlanPageData::showing($this->shown);
    }
}
