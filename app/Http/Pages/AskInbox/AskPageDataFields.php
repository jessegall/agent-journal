<?php

declare(strict_types=1);

namespace App\Http\Pages\AskInbox;

use App\Support\Layout\DeclaredLayoutData;
use App\Web\Creation\Exceptions\MissingFields;

final class AskPageDataFields
{
    private DeclaredLayoutData $shown;

    public function shown(DeclaredLayoutData $shown): self
    {
        $this->shown = $shown;

        return $this;
    }

    public function finish(): AskPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(AskPageData::class, 'shown');
        }

        return new AskPageData(shown: $this->shown);
    }
}
