<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ReplaceCalls;

use Tests\Fixtures\RefactorTools\ReplaceCalls\Support\NewShelf;

final class Builder
{
    /**
     * @return list<NewShelf>
     */
    public function shelves(): array
    {
        return [NewShelf::titled('Left'), NewShelf::titled('Right', room: 'Hall')];
    }
}
