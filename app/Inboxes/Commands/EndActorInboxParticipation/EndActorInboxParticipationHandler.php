<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\EndActorInboxParticipation;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Commands\RemoveInboxMembers\RemoveInboxMembersCommand;
use App\Inboxes\Contracts\DepartingInboxSource;
use Generator;

/**
 * Leaves each inbox the actor departs, as a leave does, so each inbox's address follows the members left.
 */
#[Atomic]
final readonly class EndActorInboxParticipationHandler implements CommandHandler
{
    public function __construct(private DepartingInboxSource $departures) {}

    /**
     * @return Generator<int, RemoveInboxMembersCommand, null, void>
     */
    public function handle(EndActorInboxParticipationCommand $command): Generator
    {
        $actor = $command->actor;

        foreach ($this->departures->inboxesOf($actor) as $inboxId) {
            yield new RemoveInboxMembersCommand($inboxId, [$actor]);
        }
    }
}
