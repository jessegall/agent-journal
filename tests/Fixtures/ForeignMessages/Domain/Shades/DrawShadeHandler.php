<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignMessages\Domain\Shades;

use Generator;
use Tests\Fixtures\ForeignMessages\Domain\Lamps\Commands\LightLampCommand;
use Tests\Fixtures\ForeignMessages\Domain\Lamps\Events\LampLit;
use Tests\Fixtures\ForeignMessages\Domain\Lamps\LampsApi;

final readonly class DrawShadeHandler
{
    use LightsLamps;

    public function __construct(private LampsApi $lamps) {}

    public function handle(string $lampId): Generator
    {
        $this->lamps->light($lampId);

        $command = new LightLampCommand($lampId);

        yield LightLampCommand::ofShade($lampId);

        yield new LampLit($lampId);

        yield $command;

        yield new DrawShadeCommand($lampId);
    }
}

final readonly class DrawShadeCommand
{
    public function __construct(public string $lampId) {}
}
