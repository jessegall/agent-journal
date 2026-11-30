<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chats;

use Domain\Chat\Http\Pages\Chats\Show as ChatPageData;

use App\Http\Components\Layout\LayoutTree;
use App\Web\Creation\Exceptions\MissingFields;

final class ShowFields
{
    private LayoutTree $shown;

    public function shown(LayoutTree $shown): self
    {
        $this->shown = $shown;

        return $this;
    }

    public function finish(): ChatPageData
    {
        if (! isset($this->shown)) {
            throw MissingFields::forType(ChatPageData::class, 'shown');
        }

        return ChatPageData::showing($this->shown);
    }
}
