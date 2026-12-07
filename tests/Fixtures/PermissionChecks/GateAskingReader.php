<?php

declare(strict_types=1);

namespace Tests\Fixtures\PermissionChecks;

use App\Actors\Contracts\Actor;
use App\Agents\Enums\AccessType;
use App\Inboxes\Models\Inbox;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * Asks Laravel's Gate, which hands the question to the policy: no finding.
 */
final readonly class GateAskingReader
{
    public function __construct(private Gate $gate) {}

    public function canEdit(): bool
    {
        return $this->gate->allows(AccessType::Edit->ability(), Inbox::class);
    }

    public function isRefusedFor(Actor $actor): bool
    {
        return $this->gate->forUser($actor)->denies(AccessType::Delete->ability(), Inbox::class);
    }
}
