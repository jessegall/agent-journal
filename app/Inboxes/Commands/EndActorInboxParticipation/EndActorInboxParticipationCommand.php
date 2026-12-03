<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\EndActorInboxParticipation;

use App\Actors\ActorReference;
use App\Bus\Command;

/**
 * An actor whose right to take part ended leaves every inbox it departs; only the action that ended the right runs it.
 *
 * @extends Command<null>
 */
final readonly class EndActorInboxParticipationCommand extends Command
{
    public function __construct(public ActorReference $actor) {}
}
