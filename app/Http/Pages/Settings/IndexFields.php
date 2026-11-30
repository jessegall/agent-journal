<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Http\Pages\Settings\Index as SettingsPageData;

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

    public function finish(): SettingsPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(SettingsPageData::class, 'shown');
        }

        return SettingsPageData::showing($this->shown);
    }
}
