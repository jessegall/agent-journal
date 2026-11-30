<?php

declare(strict_types=1);

namespace Domain\Reminders\Http\Pages\Reminders;

use Domain\Reminders\Http\Pages\Reminders\Index as RemindersPageData;

use App\Support\Layout\DeclaredLayoutData;
use App\Web\Creation\Exceptions\MissingFields;

final class IndexFields
{
    private DeclaredLayoutData $shown;

    public function shown(DeclaredLayoutData $shown): self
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
