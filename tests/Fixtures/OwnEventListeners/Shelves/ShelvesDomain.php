<?php

declare(strict_types=1);

namespace Tests\Fixtures\OwnEventListeners\Shelves;

use Tests\Fixtures\OwnEventListeners\Shelves\Events\ShelfCreated;
use Tests\Fixtures\OwnEventListeners\Shelves\Events\ShelfDeleted;
use Tests\Fixtures\OwnEventListeners\Shelves\Listeners\CloseShelfDock;
use Tests\Fixtures\OwnEventListeners\Shelves\Listeners\CountShelves;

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
            ShelfDeleted::class => [
                CloseShelfDock::class,
            ],
        ];
    }
}
