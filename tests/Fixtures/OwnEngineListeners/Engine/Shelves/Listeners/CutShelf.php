<?php

declare(strict_types=1);

namespace Tests\Fixtures\OwnEngineListeners\Engine\Shelves\Listeners;

use Tests\Fixtures\OwnEngineListeners\Engine\Shelves\Events\ShelfCreated;

final readonly class CutShelf
{
    public function handle(ShelfCreated $created): void {}
}
