<?php

declare(strict_types=1);

namespace App\Http\Pages\Sharing;

use App\Http\Pages\Sharing\Preview as SharePreviewPageData;

use App\Support\Layout\DeclaredLayoutData;
use App\Web\Creation\Exceptions\MissingFields;

final class PreviewFields
{
    private DeclaredLayoutData $shown;

    public function shown(DeclaredLayoutData $shown): self
    {
        $this->shown = $shown;

        return $this;
    }

    public function finish(): SharePreviewPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(SharePreviewPageData::class, 'shown');
        }

        return SharePreviewPageData::showing($this->shown);
    }
}
