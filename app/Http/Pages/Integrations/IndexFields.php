<?php

declare(strict_types=1);

namespace App\Http\Pages\Integrations;

use App\Http\Pages\Integrations\Index as IntegrationsPageData;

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

    public function finish(): IntegrationsPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(IntegrationsPageData::class, 'shown');
        }

        return IntegrationsPageData::showing($this->shown);
    }
}
