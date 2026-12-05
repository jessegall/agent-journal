<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataExits\Data;

use Spatie\LaravelData\Dto;

/**
 * Sent as the answer by a trait's method, so it crosses the edge and is Data.
 */
final class ReturnNote extends Dto
{
    public function __construct(public readonly string $reason) {}
}
