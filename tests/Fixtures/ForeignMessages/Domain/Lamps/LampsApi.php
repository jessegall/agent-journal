<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignMessages\Domain\Lamps;

use Tests\Fixtures\ForeignMessages\Domain\Lamps\Commands\LightLampCommand;

final readonly class LampsApi
{
    public function lightLampCommand(string $lampId): LightLampCommand
    {
        return new LightLampCommand($lampId);
    }
}
