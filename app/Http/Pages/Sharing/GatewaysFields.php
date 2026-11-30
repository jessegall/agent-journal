<?php

declare(strict_types=1);

namespace App\Http\Pages\Sharing;

use App\Http\Pages\Sharing\Gateways as GatewaySettingsPageData;

use App\Support\Layout\DeclaredLayoutData;
use App\Web\Creation\Exceptions\MissingFields;

final class GatewaysFields
{
    private DeclaredLayoutData $shown;

    public function shown(DeclaredLayoutData $shown): self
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
