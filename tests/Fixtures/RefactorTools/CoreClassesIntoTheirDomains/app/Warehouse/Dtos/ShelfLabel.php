<?php

declare(strict_types=1);

namespace App\Warehouse\Dtos;

final readonly class ShelfLabel
{
    public function __construct(public string $text) {}
}
