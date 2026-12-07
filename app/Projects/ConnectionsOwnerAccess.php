<?php

declare(strict_types=1);

namespace App\Projects;

use App\Agents\Enums\AccessType;
use App\Projects\Models\Project;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * Whether the actor of this request may manage the journal's connections, by issuing install lines; only the owner may.
 */
final readonly class ConnectionsOwnerAccess
{
    public function __construct(private Gate $authorizer) {}

    public function isGranted(): bool
    {
        return $this->authorizer->allows(AccessType::Create->ability(), Project::class);
    }
}
