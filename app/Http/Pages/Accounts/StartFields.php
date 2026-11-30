<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts;

use App\Http\Pages\Accounts\Start as StartAccountPageData;

use App\Http\Components\Layout\LayoutTree;
use App\Web\Creation\Exceptions\MissingFields;

final class StartFields
{
    private LayoutTree $shown;

    public function shown(LayoutTree $shown): self
    {
        $this->shown = $shown;

        return $this;
    }

    public function finish(): StartAccountPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(StartAccountPageData::class, 'shown');
        }

        return StartAccountPageData::showing($this->shown);
    }
}
