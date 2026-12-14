<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignMessages\Domain\Shades;

use Generator;
use Tests\Fixtures\ForeignMessages\Domain\Lamps\Commands\LightLampCommand;
use Tests\Fixtures\ForeignMessages\Domain\Lamps\LampsApi;

final readonly class DrawShadeHandler
{
    public function __construct(private LampsApi $lamps) {}

    public function handle(string $lampId): Generator
    {
        yield new LightLampCommand($lampId);
        yield $this->lamps->lightLampCommand($lampId);
        yield new DrawShadeCommand($lampId);
    }
}

final readonly class DrawShadeCommand
{
    public function __construct(public string $lampId) {}
}
