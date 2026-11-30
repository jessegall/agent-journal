<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents;

use Domain\Documents\Http\Pages\Documents\Show as DocumentPageData;

use App\Http\Components\Record\RecordLayoutData;
use App\Web\Creation\Exceptions\MissingFields;

final class ShowFields
{
    private RecordLayoutData $shown;

    public function shown(RecordLayoutData $shown): self
    {
        $this->shown = $shown;

        return $this;
    }

    public function finish(): DocumentPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(DocumentPageData::class, 'shown');
        }

        return DocumentPageData::showingRecord($this->shown);
    }
}
