<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\Sequences;

use Domain\Sequences\Http\Pages\Sequences\Edit as SequenceEditorPageData;

use App\Http\Components\Layout\LayoutTree;
use App\Web\Creation\Exceptions\MissingFields;

final class EditFields
{
    private LayoutTree $shown;

    public function shown(LayoutTree $shown): self
    {
        $this->shown = $shown;

        return $this;
    }

    public function finish(): SequenceEditorPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(SequenceEditorPageData::class, 'shown');
        }

        return SequenceEditorPageData::showing($this->shown);
    }
}
