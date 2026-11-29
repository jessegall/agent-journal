<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\DisconnectIntegration;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Connections\Integrations\Enums\IntegrationAccountStatus;
use App\Policies\ConnectionsPolicy;
use App\Support\Command;

/**
 * The owner disconnects one account at the generation their page showed: new uses stop at once and its remote cleanup
 * is queued. It answers the account's status, so a repeated disconnect answers where the first one stands.
 *
 * @extends Command<IntegrationAccountStatus>
 */
#[Authorize(ConnectionsPolicy::class, AccessType::Edit)]
final readonly class DisconnectIntegrationCommand extends Command
{
    public function __construct(public string $accountId, public int $generation) {}
}
