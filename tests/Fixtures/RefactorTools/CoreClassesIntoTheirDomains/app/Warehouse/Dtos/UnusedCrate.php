<?php

declare(strict_types=1);

namespace App\Warehouse\Dtos;

final readonly class UnusedCrate
{
    public function __construct(public int $size) {}
}
