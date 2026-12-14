<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignMessages\Domain\Lamps;

use App\Engine\Bus\CommandBus;
use Tests\Fixtures\ForeignMessages\Domain\Lamps\Commands\LightLampCommand;

final readonly class LampsApi
{
    public function __construct(private CommandBus $commands) {}

    public function light(string $lampId): void
    {
        $this->commands->dispatch(new LightLampCommand($lampId));
    }
}
