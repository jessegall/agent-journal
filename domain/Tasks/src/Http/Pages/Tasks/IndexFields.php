<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks;

use Domain\Tasks\Http\Pages\Tasks\Index as TasksPageData;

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

    public function finish(): TasksPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(TasksPageData::class, 'shown');
        }

        return TasksPageData::showing($this->shown);
    }
}
