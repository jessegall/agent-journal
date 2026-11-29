<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\StartTunnel;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\ConnectionsPolicy;
use App\Support\Command;

/**
 * The owner starts the tunnel: it is kept open until Stop, and its gateway opens now, against the settings
 * revision the page read.
 *
 * @extends Command<null>
 */
#[Authorize(ConnectionsPolicy::class, AccessType::Edit)]
final readonly class StartTunnelCommand extends Command
{
    public function __construct(public int $expectedRevision) {}
}
