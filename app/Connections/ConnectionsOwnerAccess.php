<?php

declare(strict_types=1);

namespace App\Connections;

use App\Access\Contracts\CurrentAuthorizer;
use App\Agents\Enums\AccessType;
use App\Projects\Models\Project;
use App\Projects\Policies\ConnectionsPolicy;

/**
 * Whether the actor of this request may manage the journal's connections, by issuing install lines; only the owner may.
 */
final readonly class ConnectionsOwnerAccess
{
    public function __construct(private CurrentAuthorizer $authorizer) {}

    public function isGranted(): bool
    {
        return $this->authorizer->filterActions(ConnectionsPolicy::class, Project::class, [AccessType::Create]) !== [];
    }
}
