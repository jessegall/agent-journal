<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts;

use App\Http\Pages\Accounts\Index as AccountsPageData;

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

    public function finish(): AccountsPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(AccountsPageData::class, 'shown');
        }

        return AccountsPageData::showing($this->shown);
    }
}
