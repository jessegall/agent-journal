<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\CancelIntegration;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\ConnectionsPolicy;
use App\Support\Command;

/**
 * The owner cancels a Connect: the attempt ends, its callback gateway demand ends, and a later return finds nothing.
 *
 * @extends Command<void>
 */
#[Authorize(ConnectionsPolicy::class, AccessType::Edit)]
final readonly class CancelIntegrationCommand extends Command
{
    public function __construct(public string $attemptId) {}
}
