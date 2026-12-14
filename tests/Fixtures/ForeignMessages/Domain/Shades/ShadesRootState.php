<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignMessages\Domain\Shades;

use App\Engine\States\ActorState;
use Tests\Fixtures\ForeignMessages\Domain\Lamps\Commands\LightLampCommand;

final class ShadesRootState extends ActorState
{
    /**
     * @return iterable<LightLampCommand>
     */
    public function onShadeDrawn(object $event): iterable
    {
        yield new LightLampCommand($event->lampId);
    }
}
