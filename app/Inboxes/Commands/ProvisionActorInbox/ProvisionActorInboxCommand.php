<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\ProvisionActorInbox;

use App\Actors\ActorReference;
use App\Bus\Attributes\Entry;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * Gives an actor admitted outside a request, such as the installation's owner, its personal inbox, run as the journal.
 *
 * @extends Command<null>
 */
#[Entry(CommandEntry::HostControl)]
final readonly class ProvisionActorInboxCommand extends Command
{
    public function __construct(
        public ActorReference $actor,
        public string $label,
    ) {}
}
