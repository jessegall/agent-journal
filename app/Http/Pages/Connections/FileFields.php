<?php

declare(strict_types=1);

namespace App\Http\Pages\Connections;

use App\Http\Pages\Connections\File as FilePageData;

use App\Support\Layout\DeclaredLayoutData;
use App\Web\Creation\Exceptions\MissingFields;

final class FileFields
{
    private DeclaredLayoutData $shown;

    public function shown(DeclaredLayoutData $shown): self
    {
        $this->shown = $shown;

        return $this;
    }

    public function finish(): FilePageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(FilePageData::class, 'shown');
        }

        return FilePageData::showing($this->shown);
    }
}
