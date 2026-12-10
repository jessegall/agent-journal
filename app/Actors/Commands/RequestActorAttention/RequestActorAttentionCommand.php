<?php

declare(strict_types=1);

namespace App\Actors\Commands\RequestActorAttention;

use App\Actors\ActorCommand;
use App\Actors\ActorReference;
use App\Actors\AttentionOrigin;
use App\Bus\Attributes\HandledBy;

/**
 * Asks an actor to look at what is new for it: a message it was sent, the states' messages kept for it, or a command
 * that ended past its wait. Only sending a message, a recovering message state, an answered hook and an ended output
 * run it.
 *
 * @extends ActorCommand<null>
 */
#[HandledBy(RequestActorAttentionHandler::class)]
final readonly class RequestActorAttentionCommand extends ActorCommand
{
    public function __construct(
        public ActorReference $actor,
        public AttentionOrigin $origin,
    ) {}
}
