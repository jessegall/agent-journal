<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use Spatie\LaravelData\Data;

final class SlotNotice extends Data
{
    public function __construct(public readonly string $slot, public readonly bool $isRelevant) {}
}
