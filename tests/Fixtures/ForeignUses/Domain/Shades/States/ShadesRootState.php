<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignUses\Domain\Shades\States;

use App\Engine\States\ActorState;
use Tests\Fixtures\ForeignUses\Domain\Lamps\Commands\DimLampCommand;

final class ShadesRootState extends ActorState
{
    public function onShadeDrawn(object $event): iterable
    {
        yield new DimLampCommand($event->lampId);
    }
}
