<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

final readonly class SlotAvailable
{
    public function __construct(public string $slot) {}
}
