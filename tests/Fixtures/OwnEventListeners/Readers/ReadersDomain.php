<?php

declare(strict_types=1);

namespace Tests\Fixtures\OwnEventListeners\Readers;

use Tests\Fixtures\OwnEventListeners\Readers\Listeners\CountShelves;
use Tests\Fixtures\OwnEventListeners\Shelves\Events\ShelfCreated;

final class ReadersDomain
{
    /**
     * @return array<class-string, list<class-string>>
     */
    public function listeners(): array
    {
        return [
            ShelfCreated::class => [
                CountShelves::class,
            ],
        ];
    }
}
