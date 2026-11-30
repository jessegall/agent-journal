<?php

declare(strict_types=1);

namespace App\Http\Pages\AskInbox;

use App\Http\Pages\AskInbox\Show as AskPageData;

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

    public function finish(): AskPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(AskPageData::class, 'shown');
        }

        return AskPageData::showing($this->shown);
    }
}
