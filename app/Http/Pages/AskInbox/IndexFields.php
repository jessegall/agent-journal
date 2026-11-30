<?php

declare(strict_types=1);

namespace App\Http\Pages\AskInbox;

use App\Http\Pages\AskInbox\Index as AskInboxPageData;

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

    public function finish(): AskInboxPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(AskInboxPageData::class, 'shown');
        }

        return AskInboxPageData::showing($this->shown);
    }
}
