<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignMessages\Domain\Lamps\Events;

final readonly class LampLit
{
    public function __construct(public string $lampId) {}
}
