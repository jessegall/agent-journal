<?php

declare(strict_types=1);

namespace Domain\Sequences\Contracts;

use App\Actors\ActorReference;
use Domain\Sequences\SequenceEntity;

/**
 * A step of a sequence run reached or ended.
 */
interface SequenceStepEvent extends SequenceEntity, SequenceRunEvent
{
    public ActorReference $follower { get; }

    public int $step { get; }
}
