<?php

declare(strict_types=1);

namespace Tests\Fixtures\PermissionChecks;

use App\Access\Contracts\CurrentAuthorizer;
use App\Agents\Enums\AccessType;
use App\Inboxes\Models\Inbox;

/**
 * Asks the caller's access by hand: the check a policy should make.
 */
final readonly class AccessAskingHandler
{
    public function __construct(private CurrentAuthorizer $authorizer) {}

    public function mayEdit(): bool
    {
        return $this->authorizer->isAuthorizedForModel(Inbox::class, AccessType::Edit);
    }
}
