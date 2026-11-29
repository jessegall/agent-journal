<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\PassIntegrationChallenge;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\ConnectionsPolicy;
use App\Support\Command;

/**
 * The owner's tab passes a Connect's challenge with its one-use code and is sent on to the callback origin; only
 * the owner who started the attempt passes it.
 *
 * @extends Command<string>
 */
#[Authorize(ConnectionsPolicy::class, AccessType::Edit)]
final readonly class PassIntegrationChallengeCommand extends Command
{
    public function __construct(public string $code) {}
}
