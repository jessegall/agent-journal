<?php

declare(strict_types=1);

namespace App\Http\Pages\Terminals;

use App\Http\Pages\Terminals\Show as TerminalPageData;

use App\Support\Layout\DeclaredLayoutData;
use App\Web\Creation\Exceptions\MissingFields;

final class ShowFields
{
    private DeclaredLayoutData $shown;

    public function shown(DeclaredLayoutData $shown): self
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
