<?php

declare(strict_types=1);

namespace App\Stacks;

use App\Actors\Contracts\CurrentActor;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandFacts;
use App\Events\Hooks\StateCommandAnswered;
use App\Values\StackTarget;

/**
 * Publishes a command a state answered a hook with, to run under the change's actor and authority once the change
 * commits.
 */
final readonly class StateCommandPublisher
{
    public function __construct(
        private CommandFacts $facts,
        private CurrentActor $actors,
    ) {}

    /**
     * @param  Command<mixed>  $command
     */
    public function publish(StackTarget $target, Command $command): void
    {
        $this->facts->publishAfterCommit(
            new StateCommandAnswered($target, $command, $this->actors->actor(), $this->actors->authority()),
        );
    }
}
