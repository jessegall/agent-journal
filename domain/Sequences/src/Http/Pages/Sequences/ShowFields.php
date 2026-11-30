<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\Sequences;

use Domain\Sequences\Http\Pages\Sequences\Show as SequencePageData;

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

    public function finish(): SequencePageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(SequencePageData::class, 'shown');
        }

        return SequencePageData::showing($this->shown);
    }
}
