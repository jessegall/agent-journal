<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\ConfirmIntegration;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\ConnectionsPolicy;
use App\Support\Command;

/**
 * The owner confirms, on the journal's own signed-in tab, the provider account a verified grant belongs to; the answer
 * is the account's id.
 *
 * @extends Command<string>
 */
#[Authorize(ConnectionsPolicy::class, AccessType::Create)]
final readonly class ConfirmIntegrationCommand extends Command
{
    public function __construct(public string $attemptId) {}
}
