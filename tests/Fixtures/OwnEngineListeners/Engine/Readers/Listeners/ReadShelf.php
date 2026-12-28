<?php

declare(strict_types=1);

namespace Tests\Fixtures\OwnEngineListeners\Engine\Readers\Listeners;

use Tests\Fixtures\OwnEngineListeners\Engine\Shelves\Events\ShelfCreated;

final readonly class ReadShelf
{
    public function handle(ShelfCreated $created): void {}
}
