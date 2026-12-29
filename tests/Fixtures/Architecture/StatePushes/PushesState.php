<?php

declare(strict_types=1);

namespace Tests\Fixtures\Architecture\StatePushes;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\States\Contracts\StateBuilder;
use App\Engine\States\Dto\FramePosition;
use App\Engine\States\Dto\NewFrame;
use App\Engine\States\Models\ActorFrame;

/**
 * A listener that puts a state on the stack of an actor by itself, which the rule must find.
 */
final readonly class PushesState
{
    public function __construct(private StateBuilder $states) {}

    public function handle(Actor $actor, FramePosition $position): void
    {
        ActorFrame::pushAllUnder($actor, $position, [new NewFrame('tasks.reminder')]);
    }
}
