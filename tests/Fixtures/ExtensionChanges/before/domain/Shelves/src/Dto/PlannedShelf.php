<?php

declare(strict_types=1);

namespace Domain\Shelves\Dto;

final readonly class PlannedShelf
{
    public function __construct(public string $title) {}
}
