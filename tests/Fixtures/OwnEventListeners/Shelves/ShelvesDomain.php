<?php

declare(strict_types=1);

namespace Tests\Fixtures\OwnEventListeners\Shelves;

use Tests\Fixtures\OwnEventListeners\Shelves\Listeners\CountShelves;
use Tests\Fixtures\OwnEventListeners\Shelves\Events\ShelfCreated;

final class ShelvesDomain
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
