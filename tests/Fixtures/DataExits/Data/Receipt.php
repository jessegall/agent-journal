<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataExits\Data;

use Spatie\LaravelData\Dto;

/**
 * A handler's answer, which its receipt keeps, so it is Data.
 */
final class Receipt extends Dto
{
    public function __construct(public readonly string $id) {}
}
