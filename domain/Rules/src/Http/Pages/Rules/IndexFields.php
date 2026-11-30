<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Pages\Rules;

use Domain\Rules\Http\Pages\Rules\Index as RulesPageData;

use App\Support\Layout\DeclaredLayoutData;
use App\Web\Creation\Exceptions\MissingFields;

final class IndexFields
{
    private DeclaredLayoutData $shown;

    public function shown(DeclaredLayoutData $shown): self
    {
        $this->shown = $shown;

        return $this;
    }

    public function finish(): RulesPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(RulesPageData::class, 'shown');
        }

        return RulesPageData::showing($this->shown);
    }
}
