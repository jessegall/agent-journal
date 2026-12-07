<?php

declare(strict_types=1);

namespace Tests\Fixtures\PermissionChecks;

use App\Agents\Enums\AccessType;
use App\Inboxes\Models\Inbox;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * Asks the caller's access by hand: the check a policy should make.
 */
final readonly class AccessAskingHandler
{
    public function __construct(private Gate $gate) {}

    public function canEdit(): bool
    {
        return $this->gate->allows(AccessType::Edit->ability(), Inbox::class);
    }
}
