<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Reports;

use Domain\Documents\Http\Pages\Reports\Show as ReportPageData;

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

    public function finish(): ReportPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(ReportPageData::class, 'shown');
        }

        return ReportPageData::showingRecord($this->shown);
    }
}
