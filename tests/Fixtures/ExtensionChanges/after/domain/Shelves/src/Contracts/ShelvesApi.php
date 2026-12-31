<?php

declare(strict_types=1);

namespace Domain\Shelves\Contracts;

use Domain\Shelves\Data\ShelfData;

interface ShelvesApi
{
    /**
     * @param  list<array{title: string}>  $shelves
     */
    public function write(string $title, array $shelves): void;

    public function add(ShelfData $data, bool $isFirst = false): void;

    public function shut(string $shelfId): void;

    public function count(): int;
}
