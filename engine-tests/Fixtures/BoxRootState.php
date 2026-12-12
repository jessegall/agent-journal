<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Models\User;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\RootState;
use App\Engine\States\Attributes\StateType;

/**
 * The test domain's root: it counts the boxes it hears of and starts a box check on the second.
 */
#[StateType('boxes.root')]
#[RootState(User::class)]
final class BoxRootState extends ActorState
{
    public int $boxesSeen = 0;

    // ----------[ Events ]----------

    /**
     * @return iterable<BoxValidationState>
     */
    public function onBoxStocked(BoxStocked $event): iterable
    {
        $this->boxesSeen++;

        if ($this->boxesSeen === 2) {
            yield new BoxValidationState();
        }
    }
}
