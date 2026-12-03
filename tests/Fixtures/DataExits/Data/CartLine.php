<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataExits\Data;

use Spatie\LaravelData\Dto;

/**
 * Held by a page, so it crosses the edge and is Data.
 */
final class CartLine extends Dto
{
    public function __construct(public readonly int $quantity) {}
}
