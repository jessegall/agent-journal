<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\Sequences;

use Domain\Sequences\Http\Pages\Sequences\Create as NewSequencePageData;

use App\Http\Components\Layout\LayoutTree;
use App\Web\Creation\Exceptions\MissingFields;

final class CreateFields
{
    private LayoutTree $shown;

    public function shown(LayoutTree $shown): self
    {
        $this->shown = $shown;

        return $this;
    }

    public function finish(): NewSequencePageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(NewSequencePageData::class, 'shown');
        }

        return NewSequencePageData::showing($this->shown);
    }
}
