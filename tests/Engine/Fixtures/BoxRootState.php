<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\States\ActorState;
use App\Engine\States\Attributes\State;
use App\Models\User;

/**
 * The test domain's root: it counts the boxes that were stocked and starts a box check on the second.
 */
#[State(User::class, 'boxes.root', isRoot: true)]
final class BoxRootState extends ActorState
{
    public int $boxesSeen = 0;

    /**
     * @param  BoxStocked  $event
     * @return iterable<BoxValidationState|BoxPackingState>
     */
    public function onBoxStocked(BoxStocked $event): iterable
    {
        if ($event->label === BoxPackingState::LABEL) {
            yield new BoxPackingState();

            return;
        }

        $this->boxesSeen++;

        if ($this->boxesSeen === 2) {
            yield new BoxValidationState();
        }
    }
}
