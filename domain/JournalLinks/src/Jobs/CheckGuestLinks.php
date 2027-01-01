<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\RecoverableJob;
use Domain\JournalLinks\Commands\EndGuestLink\EndGuestLinkCommand;
use Domain\JournalLinks\Support\GuestAccess;

/**
 * Ends the guest links of a chat that may not stand any more.
 */
final readonly class CheckGuestLinks implements RecoverableJob
{
    public function __construct(public string $inboxId) {}

    /**
     * Ends each link whose inviter lost the right to invite, or whose guest is no member any more.
     */
    public function handle(CommandBus $commands, GuestAccess $access): void
    {
        foreach ($access->lostIn($this->inboxId) as $linkId) {
            $commands->dispatch(new EndGuestLinkCommand($linkId));
        }
    }
}
