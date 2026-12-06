<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use Spatie\LaravelData\Data;

final class SlotInput extends Data
{
    public function __construct(public readonly string $slot) {}
}
