<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\EndActorInboxParticipation;

use App\Actors\ActorReference;
use App\Bus\Attributes\HandledBy;
use App\Inboxes\InboxCommand;

/**
 * An actor whose right to take part ended leaves every inbox it departs; only the action that ended the right runs it.
 *
 * @extends InboxCommand<null>
 */
#[HandledBy(EndActorInboxParticipationHandler::class)]
final readonly class EndActorInboxParticipationCommand extends InboxCommand
{
    public function __construct(public ActorReference $actor) {}
}
