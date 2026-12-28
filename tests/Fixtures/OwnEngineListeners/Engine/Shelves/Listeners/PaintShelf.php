<?php

declare(strict_types=1);

namespace Tests\Fixtures\OwnEngineListeners\Engine\Shelves\Listeners;

use Tests\Fixtures\OwnEngineListeners\Engine\Shelves\Events\ShelfMoved;

final readonly class PaintShelf
{
    public function handle(ShelfMoved $moved): void {}
}
