<?php

declare(strict_types=1);

namespace Tests\Fixtures\StateBuilder;

use App\Engine\States\ActorState;

/**
 * A state with one value every build must give and one with a default.
 */
final class LampState extends ActorState
{
    /**
     * The room the lamp stands in, which has no default.
     */
    public string $room;

    /**
     * Whether the lamp is on.
     */
    public bool $isOn = false;
}
