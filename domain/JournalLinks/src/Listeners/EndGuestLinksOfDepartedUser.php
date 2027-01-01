<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Events\ActorLeft;
use Domain\JournalLinks\Commands\EndGuestLink\EndGuestLinkCommand;
use Domain\JournalLinks\Models\GuestLink;

/**
 * Ends the guest links of a user who left the journal.
 */
final readonly class EndGuestLinksOfDepartedUser
{
    public function __construct(private CommandBus $commands) {}

    public function handle(ActorLeft $event): void
    {
        foreach (GuestLink::query()->invitedBy($event->actorId)->notEnded()->pluck('id') as $linkId) {
            $this->commands->dispatch(new EndGuestLinkCommand($linkId));
        }
    }
}
