<?php

declare(strict_types=1);

namespace App\Projects;

use App\Access\Contracts\CurrentAuthorizer;
use App\Agents\Enums\AccessType;
use App\Projects\Models\Project;

/**
 * Whether the actor of this request may manage the journal's connections, by issuing install lines; only the owner may.
 */
final readonly class ConnectionsOwnerAccess
{
    public function __construct(private CurrentAuthorizer $authorizer) {}

    public function isGranted(): bool
    {
        return $this->authorizer->isAuthorizedForModel(Project::class, AccessType::Create);
    }
}
