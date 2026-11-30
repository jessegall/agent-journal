<?php

declare(strict_types=1);

namespace App\Http\Pages\Connections;

use App\Http\Pages\Connections\Device as DeviceApprovalPageData;

use App\Http\Components\Layout\LayoutTree;
use App\Web\Creation\Exceptions\MissingFields;

final class DeviceFields
{
    private LayoutTree $shown;

    public function shown(LayoutTree $shown): self
    {
        $this->shown = $shown;

        return $this;
    }

    public function finish(): DeviceApprovalPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(DeviceApprovalPageData::class, 'shown');
        }

        return DeviceApprovalPageData::showing($this->shown);
    }
}
