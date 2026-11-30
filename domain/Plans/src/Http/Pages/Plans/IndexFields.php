<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans;

use Domain\Plans\Http\Pages\Plans\Index as PlansPageData;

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

    public function finish(): PlansPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(PlansPageData::class, 'shown');
        }

        return PlansPageData::showing($this->shown);
    }
}
