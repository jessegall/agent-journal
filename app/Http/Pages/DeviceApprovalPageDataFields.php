<?php

declare(strict_types=1);

namespace App\Http\Pages;

use App\Support\Layout\DeclaredLayoutData;
use App\Web\Creation\Exceptions\MissingFields;

final class DeviceApprovalPageDataFields
{
    private DeclaredLayoutData $shown;

    public function shown(DeclaredLayoutData $shown): self
    {
        $this->shown = $shown;

        return $this;
    }

    public function finish(): DeviceApprovalPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(DeviceApprovalPageData::class, 'shown');
        }

        return new DeviceApprovalPageData(shown: $this->shown);
    }
}
