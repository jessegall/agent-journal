<?php

declare(strict_types=1);

namespace Domain\Shelves\Contracts;

use Domain\Shelves\Data\ShelfData;
use Domain\Shelves\Dto\PlannedShelf;

interface ShelvesApi
{
    /**
     * @param  list<PlannedShelf>  $shelves
     */
    public function write(string $title, array $shelves): void;

    public function add(ShelfData $data): void;

    public function close(string $shelfId): void;
}
