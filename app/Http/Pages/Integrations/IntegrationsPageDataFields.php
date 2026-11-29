<?php

declare(strict_types=1);

namespace App\Http\Pages\Integrations;

use App\Support\Layout\DeclaredLayoutData;
use App\Web\Creation\Exceptions\MissingFields;

final class IntegrationsPageDataFields
{
    private DeclaredLayoutData $shown;

    public function shown(DeclaredLayoutData $shown): self
    {
        $this->shown = $shown;

        return $this;
    }

    public function finish(): IntegrationsPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(IntegrationsPageData::class, 'shown');
        }

        return new IntegrationsPageData(shown: $this->shown);
    }
}
