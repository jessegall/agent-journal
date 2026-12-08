<?php

declare(strict_types=1);

namespace App\Records\Dtos\Support;

use Carbon\CarbonImmutable;

/**
 * The moment a caller asks about.
 */
final readonly class MomentSelection
{
    public function __construct(public CarbonImmutable $moment) {}
}
