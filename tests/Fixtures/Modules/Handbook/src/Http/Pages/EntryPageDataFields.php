<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Handbook\Http\Pages;

use App\Http\Components\Layout\LayoutTree;
use App\Web\Creation\Exceptions\MissingFields;

final class EntryPageDataFields
{
    private LayoutTree $shown;

    public function shown(LayoutTree $shown): self
    {
        $this->shown = $shown;

        return $this;
    }

    public function finish(): EntryPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(EntryPageData::class, 'shown');
        }

        return EntryPageData::showing($this->shown);
    }
}
