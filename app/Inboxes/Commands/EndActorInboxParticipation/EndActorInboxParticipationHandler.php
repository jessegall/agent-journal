<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\EndActorInboxParticipation;

use App\Bus\Attributes\Atomic;
use App\Bus\Command;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Contracts\DepartingInboxSource;
use Generator;

/**
 * Leaves the inboxes the actor departs through the command of the domain that holds them.
 *
 * @deprecated
 */
#[Atomic]
final readonly class EndActorInboxParticipationHandler implements CommandHandler
{
    public function __construct(private DepartingInboxSource $departures) {}

    /**
     * @return Generator<int, Command<mixed>, null, void>
     */
    public function handle(EndActorInboxParticipationCommand $command): Generator
    {
        $departure = $this->departures->departureOf($command->actor);

        if ($departure->isDefined()) {
            yield $departure->get();
        }
    }
}
