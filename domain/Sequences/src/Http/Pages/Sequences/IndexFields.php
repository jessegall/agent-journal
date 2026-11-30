<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\Sequences;

use Domain\Sequences\Http\Pages\Sequences\Index as SequenceIndexPageData;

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

    public function finish(): SequenceIndexPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(SequenceIndexPageData::class, 'shown');
        }

        return SequenceIndexPageData::showing($this->shown);
    }
}
