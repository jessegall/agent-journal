<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\EndActorInboxParticipation;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Commands\LeaveInbox\LeaveInboxCommand;
use App\Inboxes\Contracts\DepartingInboxSource;
use Generator;

/**
 * Leaves each inbox the actor departs, as a leave does, so each inbox's address follows the members left.
 */
#[AtomicChildren('Ending the right includes leaving its inboxes.')]
final readonly class EndActorInboxParticipationHandler implements CommandHandler
{
    public function __construct(private DepartingInboxSource $departures) {}

    /**
     * @return Generator<int, LeaveInboxCommand, null, null>
     */
    public function handle(EndActorInboxParticipationCommand $command): Generator
    {
        foreach ($this->departures->inboxesOf($command->actor) as $inboxId) {
            yield new LeaveInboxCommand($inboxId, [$command->actor]);
        }

        return null;
    }
}
