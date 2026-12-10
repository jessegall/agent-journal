<?php

declare(strict_types=1);

namespace Domain\Sequences\Contracts;

use App\Deprecated\Actors\ActorReference;

/**
 * A step of a sequence run reached or ended.
 *
 * @deprecated
 */
interface SequenceStepEvent extends SequenceRunEvent
{
    public ActorReference $follower { get; }

    public int $step { get; }
}
