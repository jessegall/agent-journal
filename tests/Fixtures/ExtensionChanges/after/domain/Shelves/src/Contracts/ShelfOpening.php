<?php

declare(strict_types=1);

namespace Domain\Shelves\Contracts;

interface ShelfOpening
{
    public function open(string $shelfId): void;

    public function label(): string;
}
