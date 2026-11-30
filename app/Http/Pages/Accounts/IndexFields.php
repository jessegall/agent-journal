<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts;

use App\Http\Pages\Accounts\Index as AccountsPageData;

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

    public function finish(): AccountsPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(AccountsPageData::class, 'shown');
        }

        return AccountsPageData::showing($this->shown);
    }
}
