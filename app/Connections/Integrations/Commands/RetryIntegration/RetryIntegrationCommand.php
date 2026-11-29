<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\RetryIntegration;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\ConnectionsPolicy;
use App\Support\Command;

/**
 * The owner asks for a disconnected account's waiting remote cleanup to be tried again now.
 *
 * @extends Command<void>
 */
#[Authorize(ConnectionsPolicy::class, AccessType::Edit)]
final readonly class RetryIntegrationCommand extends Command
{
    public function __construct(public string $accountId) {}
}
