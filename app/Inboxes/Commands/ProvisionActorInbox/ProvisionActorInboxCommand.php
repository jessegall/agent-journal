<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\ProvisionActorInbox;

use App\Actors\ActorReference;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Command;

/**
 * Gives an actor its personal inbox; only the actions that make an actor, the start of an agent and the installation's
 * owner, run it.
 *
 * When no personal address exists, the choice of an existing inbox reads its unlocked memberships.
 *
 * @extends Command<null>
 */
#[ReadsOneSnapshot]
final readonly class ProvisionActorInboxCommand extends Command
{
    public function __construct(
        public ActorReference $actor,
        public string $label,
    ) {}
}
