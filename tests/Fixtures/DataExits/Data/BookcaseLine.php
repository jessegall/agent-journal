<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataExits\Data;

use Spatie\LaravelData\Dto;

/**
 * Sent as JSON through array_map(BookcaseLine::of(...), ...), so it is a Data.
 */
final class BookcaseLine extends Dto
{
    public function __construct(public readonly string $label) {}

    public static function of(string $label): self
    {
        return new self($label);
    }
}
