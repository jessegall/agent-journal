<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\ReconnectIntegration;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\ConnectionsPolicy;
use App\Support\Command;

/**
 * The owner connects an account that needs it again: a Connect at the account's instance that only the same provider
 * account can complete. It answers the browser address of the Connect's first step.
 *
 * @extends Command<string>
 */
#[Authorize(ConnectionsPolicy::class, AccessType::Edit)]
final readonly class ReconnectIntegrationCommand extends Command
{
    public function __construct(public string $accountId, public string $requestId) {}
}
