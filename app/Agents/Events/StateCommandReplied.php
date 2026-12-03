<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Access\Contracts\AuthoritySource;
use App\Actors\ActorReference;
use App\Bus\Contracts\Command;
use App\Bus\Results\DefersUntilCommit;
use App\States\Data\StackTarget;

/**
 * A state answered a hook or a moment of its frame's life with a command, which runs under the actor and authority
 * of the change once it commits, so a rolled-back change leaves nothing to run.
 */
final readonly class StateCommandReplied implements HookEvent
{
    use DefersUntilCommit;

    /**
     * @param  Command<mixed>  $command
     */
    public function __construct(
        public StackTarget $target,
        public Command $command,
        public ActorReference $actor,
        public AuthoritySource $authority,
    ) {}
}
