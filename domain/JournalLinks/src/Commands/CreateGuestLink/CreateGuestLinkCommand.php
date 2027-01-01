<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\CreateGuestLink;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\JournalLinks\Data\GuestLinkReceiptData;
use Domain\JournalLinks\Dto\GuestRequested;

/**
 * Makes a link that lets one guest into a chat.
 *
 * @extends Command<GuestLinkReceiptData>
 */
#[Atomic]
final readonly class CreateGuestLinkCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public string $inboxId, public GuestRequested $requested) {}
}
