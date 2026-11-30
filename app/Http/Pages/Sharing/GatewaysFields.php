<?php

declare(strict_types=1);

namespace App\Http\Pages\Sharing;

use App\Http\Pages\Sharing\Gateways as GatewaySettingsPageData;

use App\Http\Components\Layout\LayoutTree;
use App\Web\Creation\Exceptions\MissingFields;

final class GatewaysFields
{
    private LayoutTree $shown;

    public function shown(LayoutTree $shown): self
    {
        $this->shown = $shown;

        return $this;
    }

    public function finish(): GatewaySettingsPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(GatewaySettingsPageData::class, 'shown');
        }

        return GatewaySettingsPageData::showing($this->shown);
    }
}
