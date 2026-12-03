<?php

declare(strict_types=1);

namespace Tests\Fixtures\FormattedDates;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A value made once with its date and once with the date formatted by hand.
 */
final class DatedValues extends Data
{
    public function __construct(public readonly CarbonImmutable|string $at) {}

    public static function ofDate(CarbonImmutable $at): self
    {
        return new self($at);
    }

    public static function ofText(CarbonImmutable $at): self
    {
        return new self($at->toIso8601String());
    }
}
