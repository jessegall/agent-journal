<?php

declare(strict_types=1);

namespace App\Http\Pages\Connections;

use App\Http\Pages\Connections\File as FilePageData;

use App\Http\Components\Layout\LayoutTree;
use App\Web\Creation\Exceptions\MissingFields;

final class FileFields
{
    private LayoutTree $shown;

    public function shown(LayoutTree $shown): self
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
