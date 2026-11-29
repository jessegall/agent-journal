<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\ContinueIntegration;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\ConnectionsPolicy;
use App\Support\Command;

/**
 * The owner goes on with a Connect from its tab, as after a provider's installation finished elsewhere: a fresh first
 * browser step is minted for the same attempt. The answer is its address.
 *
 * @extends Command<string>
 */
#[Authorize(ConnectionsPolicy::class, AccessType::Edit)]
final readonly class ContinueIntegrationCommand extends Command
{
    public function __construct(public string $attemptId) {}
}
