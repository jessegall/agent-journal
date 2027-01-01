<?php

declare(strict_types=1);

namespace App\Engine\Sharing;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Some;
use App\Engine\Records\Models\SharedLink;
use App\Engine\Sharing\Commands\EndTunnelSharedLinks\EndTunnelSharedLinksCommand;
use App\Engine\Sharing\Commands\PauseSharedLinkLease\PauseSharedLinkLeaseCommand;
use App\Engine\Sharing\Enums\LinkDoor;

/**
 * The shared pages that open through the tunnel.
 */
final readonly class SharedTunnelLinks
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Ends them, as that address is left.
     */
    public function end(): void
    {
        $this->commands->dispatch(new EndTunnelSharedLinksCommand());
    }

    /**
     * Holds them until that address is there again.
     */
    public function pause(): void
    {
        $this->commands->dispatch(new PauseSharedLinkLeaseCommand(new Some(LinkDoor::Tunnel)));
    }

    /**
     * How many are open.
     */
    public function count(): int
    {
        return SharedLink::query()->open()->throughDoor(LinkDoor::Tunnel)->count();
    }
}
