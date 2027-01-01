<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Commands\EndTunnelSharedLinks;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\Enums\SharedLinkEndReason;
use App\Engine\Records\Models\SharedCopy;
use App\Engine\Records\Models\SharedLink;
use App\Engine\Sharing\Enums\LinkDoor;
use App\Engine\Sharing\Models\SharedLinkLease;
use App\Engine\Options\Some;

#[Handles(EndTunnelSharedLinksCommand::class)]
final readonly class EndTunnelSharedLinksHandler extends CommandHandler
{
    /**
     * Ends the links, drops the reviews made for the tunnel and closes a lease through it.
     */
    public function handle(EndTunnelSharedLinksCommand $command): void
    {
        SharedLink::endAll(SharedLink::query()->throughDoor(LinkDoor::Tunnel), SharedLinkEndReason::AddressLeft);

        SharedCopy::dropReviewsOf(SharedCopy::query()->where('door', LinkDoor::Tunnel->value));

        SharedLinkLease::pause(new Some(LinkDoor::Tunnel));
    }
}
