<?php

declare(strict_types=1);

namespace Tests\Fixtures\StateEventActors;

use App\Engine\Sessions\Events\DriverRunStarted;
use App\Engine\Sessions\Events\ToolRefused;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;

final class WaitState extends ActorState
{
    public function onUnscoped(DriverRunStarted $event): array
    {
        return [];
    }

    #[ForActor('actorId')]
    public function onScoped(DriverRunStarted $event): array
    {
        return [];
    }

    public function onOtherInput(string $input): array
    {
        return [];
    }

    #[ForActor('actorId')]
    public function onUndelivered(ToolRefused $event): array
    {
        return [];
    }
}
