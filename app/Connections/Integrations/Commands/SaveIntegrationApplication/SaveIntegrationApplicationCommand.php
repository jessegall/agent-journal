<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\SaveIntegrationApplication;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\ConnectionsPolicy;
use App\Support\Command;

/**
 * The owner keeps the OAuth client they registered at a provider for one application of theirs: its client id, and the
 * client secret already sealed under a reference the server made; the command never carries the secret itself.
 *
 * @extends Command<void>
 */
#[Authorize(ConnectionsPolicy::class, AccessType::Edit)]
final readonly class SaveIntegrationApplicationCommand extends Command
{
    public function __construct(public string $applicationId, public string $clientId, public string $secretRef) {}
}
