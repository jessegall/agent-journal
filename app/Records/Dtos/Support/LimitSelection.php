<?php

declare(strict_types=1);

namespace App\Records\Dtos\Support;

/**
 * The most records a caller asks for.
 */
final readonly class LimitSelection
{
    public function __construct(public int $limit) {}
}
