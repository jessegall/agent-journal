<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use Spatie\LaravelData\Data;

final class SlotPlan extends Data
{
    public function __construct(
        public readonly string $slot,
        public readonly int $iterations,
        public readonly string|null $deadline = null,
    ) {}
}
