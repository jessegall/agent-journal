<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignMessages\Domain\Shades;

use Tests\Fixtures\ForeignMessages\Domain\Lamps\Commands\LightLampCommand;

trait LightsLamps
{
    private function lightCommandOf(string $lampId): LightLampCommand
    {
        return new LightLampCommand($lampId);
    }
}
