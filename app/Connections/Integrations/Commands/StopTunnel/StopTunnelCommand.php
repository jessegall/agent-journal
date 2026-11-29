<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\StopTunnel;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\ConnectionsPolicy;
use App\Support\Command;

/**
 * The owner stops the tunnel: it is no longer kept open, and its gateway closes now; a Connect that needs it opens
 * it again. It is checked against the settings revision the page read.
 *
 * @extends Command<null>
 */
#[Authorize(ConnectionsPolicy::class, AccessType::Edit)]
final readonly class StopTunnelCommand extends Command
{
    public function __construct(public int $expectedRevision) {}
}
