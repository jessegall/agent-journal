<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\EndGuestLink;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Models\GuestLine;
use Domain\JournalLinks\Models\GuestLink;
use Domain\JournalLinks\Support\GuestSeats;

#[Handles(EndGuestLinkCommand::class)]
final readonly class EndGuestLinkHandler extends CommandHandler
{
    public function __construct(private GuestSeats $seats) {}

    /**
     * Ends the link and takes its guest out of the chat; false when it was over already.
     */
    public function handle(EndGuestLinkCommand $command): bool
    {
        foreach (GuestLink::query()->whereKey($command->linkId)->notEnded()->option() as $link) {
            $link->end();

            // A join that came in between filled in the guest, who has to leave too.
            $link->refresh();

            $this->seats->leave($link->inbox_id, $link->guest_actor_id);

            GuestLine::dropUnused($link->inbox_id);

            return true;
        }

        return false;
    }
}
