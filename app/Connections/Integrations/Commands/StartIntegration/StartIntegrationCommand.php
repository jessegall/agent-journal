<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\StartIntegration;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\ConnectionsPolicy;
use App\Support\Command;

/**
 * The owner connects a provider account at the hosted service or at a self-hosted address: the address is checked and
 * the connection's recipients frozen before anything else happens, and the attempt is reserved under the request id.
 * The answer is the first browser step's address on the callback origin.
 *
 * @extends Command<string>
 */
#[Authorize(ConnectionsPolicy::class, AccessType::Create)]
final readonly class StartIntegrationCommand extends Command
{
    public function __construct(public string $provider, public string $baseAddress, public string $requestId) {}
}
