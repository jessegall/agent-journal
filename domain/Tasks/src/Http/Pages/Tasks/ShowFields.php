<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks;

use Domain\Tasks\Http\Pages\Tasks\Show as TaskPageData;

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

    public function finish(): TaskPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(TaskPageData::class, 'shown');
        }

        return TaskPageData::showing($this->shown);
    }
}
