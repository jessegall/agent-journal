<?php

declare(strict_types=1);

namespace Tests\Fixtures\ActorReferenceCopies;

use App\Deprecated\Actors\Contracts\Actor;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\Command;

/**
 * A copy of a reference, of a command's dispatcher, and a reference made from an actor, which is the one call allowed.
 */
final class ActorReferenceCopy
{
    public function copy(ActorReference $reference): ActorReference
    {
        return ActorReference::of($reference);
    }

    /**
     * @param  Command<mixed>  $command
     */
    public function dispatcher(Command $command): ActorReference
    {
        return ActorReference::of($command->actor());
    }

    public function fromActor(Actor $actor): ActorReference
    {
        return ActorReference::of($actor);
    }
}
