<?php

declare(strict_types=1);

namespace Tests\Fixtures\OwnEngineListeners\Engine\Domains;

use Tests\Fixtures\OwnEngineListeners\Engine\Readers\Listeners\ReadShelf;
use Tests\Fixtures\OwnEngineListeners\Engine\Shelves\Events\ShelfCreated;
use Tests\Fixtures\OwnEngineListeners\Engine\Shelves\Events\ShelfMoved;
use Tests\Fixtures\OwnEngineListeners\Engine\Shelves\Listeners\CutShelf;
use Tests\Fixtures\OwnEngineListeners\Engine\Shelves\Listeners\PaintShelf;

final class EngineProvider
{
    private const array ENGINE_LISTENERS = [
        ShelfCreated::class => [CutShelf::class, ReadShelf::class],
        ShelfMoved::class => [PaintShelf::class],
    ];
}
