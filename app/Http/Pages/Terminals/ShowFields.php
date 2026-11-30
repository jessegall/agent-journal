<?php

declare(strict_types=1);

namespace App\Http\Pages\Terminals;

use App\Http\Pages\Terminals\Show as TerminalPageData;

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

    public function finish(): TerminalPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(TerminalPageData::class, 'shown');
        }

        return TerminalPageData::showing($this->shown);
    }
}
