<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Actors\KeyedActor;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\RootState;
use App\Engine\States\Attributes\StateType;

/**
 * The test domain's root: it counts the shelves it hears of and starts a shelf check on the second.
 */
#[StateType('shelves.root')]
#[RootState(KeyedActor::class)]
final class ShelfRootState extends ActorState
{
    public int $shelvesSeen = 0;

    // ----------[ Events ]----------

    /**
     * @return iterable<ShelfCheckState>
     */
    public function onShelfStocked(ShelfStocked $event): iterable
    {
        $this->shelvesSeen++;

        if ($this->shelvesSeen === 2) {
            yield new ShelfCheckState();
        }
    }
}
