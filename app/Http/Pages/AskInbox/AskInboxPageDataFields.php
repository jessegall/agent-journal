<?php

declare(strict_types=1);

namespace App\Http\Pages\AskInbox;

use App\Support\Layout\DeclaredLayoutData;
use App\Web\Creation\Exceptions\MissingFields;

final class AskInboxPageDataFields
{
    private DeclaredLayoutData $shown;

    public function shown(DeclaredLayoutData $shown): self
    {
        $this->shown = $shown;

        return $this;
    }

    public function finish(): AskInboxPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(AskInboxPageData::class, 'shown');
        }

        return new AskInboxPageData(shown: $this->shown);
    }
}
