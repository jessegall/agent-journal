<?php

declare(strict_types=1);

namespace App\Http\Pages\Requests;

use App\Http\Pages\Requests\Show as RequestPageData;

use App\Http\Components\Layout\LayoutTree;
use App\Web\Creation\Exceptions\MissingFields;

final class ShowFields
{
    private LayoutTree $shown;

    public function shown(LayoutTree $shown): self
    {
        $this->shown = $shown;

        return $this;
    }

    public function finish(): RequestPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(RequestPageData::class, 'shown');
        }

        return RequestPageData::showing($this->shown);
    }
}
