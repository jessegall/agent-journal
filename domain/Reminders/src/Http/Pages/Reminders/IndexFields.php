<?php

declare(strict_types=1);

namespace Domain\Reminders\Http\Pages\Reminders;

use Domain\Reminders\Http\Pages\Reminders\Index as RemindersPageData;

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

    public function finish(): RemindersPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(RemindersPageData::class, 'shown');
        }

        return RemindersPageData::showing($this->shown);
    }
}
